<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\CustomerDocument;
use App\Notifications\PasswordChangedNotification;
use App\Services\Bookings\CustomerDirectory;
use App\Services\Documents\DocumentAccess;
use App\Services\Documents\DocumentStorage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\File;

/** The signed-in website customer's own account: details, password and documents. Every query is limited to their own bookings. */
class SiteAccountController extends Controller
{
    private function me(Request $request)
    {
        $u = $request->user();
        abort_unless($u && CustomerDirectory::isCustomer($u) && $u->is_active, 401);

        return $u;
    }

    public function profile(Request $request): JsonResponse
    {
        $u = $this->me($request);
        $in = $request->validate(['name' => ['required', 'string', 'max:140'], 'phone' => ['nullable', 'string', 'max:30', 'regex:/^[+\d][\d\s\-()]{6,}$/']]);
        $u->forceFill(['name' => trim(strip_tags($in['name'])), 'phone' => $in['phone'] ?? null])->save();

        return $this->json(['ok' => true, 'user' => SiteAuthController::publicUser($u->fresh())]);
    }

    public function password(Request $request): JsonResponse
    {
        $u = $this->me($request);
        $in = $request->validate(['current' => ['required', 'string'], 'password' => ['required', 'string', 'min:8', 'max:100']]);
        if (! Hash::check($in['current'], $u->password)) {
            return $this->json(['ok' => false, 'code' => 'wrong_current'], 422);
        }
        $u->forceFill(['password' => $in['password']])->save();
        try {
            $u->notify(new PasswordChangedNotification);
        } catch (\Throwable $e) {
            report($e);
        }

        return $this->json(['ok' => true]);
    }

    /** @return list<array<string, mixed>> */
    public static function documentsFor($user): array
    {
        return CustomerDocument::query()->whereIn('booking_id', Booking::query()->where('user_id', $user->id)->select('id'))
            ->with('booking:id,reference')->latest('id')->limit(200)->get()->map(fn (CustomerDocument $d) => [
                'id' => 'd' . $d->id, 'name' => $d->original_name, 'type' => strtoupper(pathinfo($d->original_name, PATHINFO_EXTENSION)) ?: 'FILE',
                'size' => (int) $d->size, 'uploaded' => $d->created_at?->toIso8601String(), 'bookingRef' => $d->booking?->reference ?? '',
                'source' => $d->uploaded_by === $user->id ? 'You' : 'LuxyBiz',
            ])->all();
    }

    public function upload(Request $request, DocumentStorage $storage): JsonResponse
    {
        $u = $this->me($request);
        $in = $request->validate([
            'bookingReference' => ['required', 'string', 'max:40'],
            'file' => ['required', File::types(DocumentStorage::EXTENSIONS)->max(DocumentStorage::MAX_KB)],
        ], ['file.mimes' => 'Only PDF, JPG and PNG files are accepted.', 'file.max' => 'The file is over the 5 MB limit.']);
        $booking = Booking::query()->where('user_id', $u->id)->where('reference', $in['bookingReference'])->first();
        if (! $booking) {
            return $this->json(['ok' => false, 'message' => 'Choose one of your bookings to attach the document to.'], 422);
        }
        try {
            $doc = $storage->store($booking, $request->file('file'), 'other', null, null, $u);
        } catch (\DomainException $e) {
            return $this->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }
        \App\Support\SafeAudit::log('document.uploaded', 'Customer uploaded a document to booking ' . $booking->reference, [
            'subject_id' => $doc->id, 'subject_type' => 'CustomerDocument', 'booking_id' => $booking->id, 'booking_reference' => $booking->reference,
            'type' => $doc->type, 'mime' => $doc->mime, 'size' => $doc->size, 'sha256' => $doc->sha256,
        ]);

        return $this->json(['ok' => true, 'document' => collect(self::documentsFor($u))->firstWhere('id', 'd' . $doc->id)], 201);
    }

    public function download(Request $request, int $id, DocumentAccess $access)
    {
        $u = $this->me($request);
        $doc = CustomerDocument::query()->whereIn('booking_id', Booking::query()->where('user_id', $u->id)->select('id'))->findOrFail($id);
        try {
            return $access->open($doc, $u, $request->query('view') ? 'view' : 'download', $request);
        } catch (\DomainException $e) {
            abort(404, $e->getMessage());
        }
    }

    /** A customer can remove only what they uploaded themselves. */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $u = $this->me($request);
        $doc = CustomerDocument::query()->whereIn('booking_id', Booking::query()->where('user_id', $u->id)->select('id'))->where('uploaded_by', $u->id)->find($id);
        if (! $doc) {
            return $this->json(['ok' => false], 404);
        }
        \App\Support\SafeAudit::log('document.deleted', 'Customer removed their document from booking ' . $doc->booking?->reference, [
            'subject_id' => $doc->id, 'subject_type' => 'CustomerDocument', 'booking_id' => $doc->booking_id, 'type' => $doc->type, 'size' => $doc->size, 'sha256' => $doc->sha256,
        ]);
        $doc->delete();

        return $this->json(['ok' => true]);
    }

    private function json(array $d, int $status = 200): JsonResponse
    {
        return response()->json($d, $status)->header('Cache-Control', 'no-store');
    }
}
