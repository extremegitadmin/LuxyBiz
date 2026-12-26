/* =========================================================
   LuxyWellness: the wellness packages shown on the Wellness Packages pages.
   - The five Ayurveda programs (3, 5, 7, 10 and 14+ days) moved here from the home page.
   - The Kerala Wellness Retreat is read from LuxyCatalog (single source for that package).
   Both are normalised to one shape, so the listing page and the detail page treat them identically.
   Tier pricing reuses LuxyCatalog.priceForTier (Silver x1, Gold x1.25, Platinum x1.5).
   Prices and copy are demo content, like the rest of the catalog: replace with your packages API.
   ========================================================= */
(function (w) {
  'use strict';
  var C = w.LuxyCatalog;
  var U = function (id, wd, ht) { return 'https://images.unsplash.com/photo-' + id + '?fm=jpg&q=80&w=' + wd + '&h=' + ht + '&fit=crop&auto=format'; };
  var IMG = { leaf: '1649349103703-f9b2e71fbd0e', boat: '1654530050931-3b02b28570c1', gardens: '1736950825214-1b5e2bdbb5f8', lighthouse: '1695030744519-3f3042b3af26' };

  var NOTE = 'Wellness stays are for rest and restoration and are not a substitute for medical care. Any Ayurvedic consultation is arranged with a qualified practitioner, and you can share health needs when you book.';
  var COMMON_INC = ['Daily Ayurvedic meals planned around your constitution', 'Daily yoga and breathing sessions with a local teacher', 'Airport transfers in Thiruvananthapuram', 'One named planner, on call from booking to departure'];
  // TIERS DISABLED (client request): the Silver / Gold / Platinum categories are commented out for wellness packages.
  // Remove the leading "// " from the lines below (and in wellness-package.js, wellness-tiers.js, wellness-packages.js) to bring them back.
  // var ACCOM = {
  //   silver: ['Silver Comfort', 'Essential services and the full programme, at a comfortable pace.'],
  //   gold: ['Gold Premium', 'Enhanced inclusions and personalised service throughout the programme.'],
  //   platinum: ['Platinum Signature', 'Our top tier, with priority planning and service.']
  // };
  /* Prices are still calculated from the base (Silver) rate, so every package shows one price and the booking form keeps working. */
  var BASE_TIER = 'silver';
  var SAMPLE_DAY = [
    ['Morning', 'A quiet start', 'Yoga and breathing on a mist-covered terrace or a lake-facing deck, led by a local teacher.'],
    ['Midday', 'A slow middle', 'A long lunch built around what grew nearby, then time to rest, read or float on the water.'],
    ['Evening', 'An early evening', 'A walk as the light softens, a lamp-lit dinner and a very early night.']
  ];

  function program(o) {
    o.nights = o.days - 1; o.source = 'program'; o.usdBase = o.usd;
    o.dest = 'Kerala coast'; o.tourLike = { usd: o.usd };
    /* o.accom = ACCOM;  (tiers disabled) */ o.note = NOTE; o.sampleDay = SAMPLE_DAY;
    o.inclusions = o.inclusions.concat(COMMON_INC);
    return o;
  }
  var P = [
    program({ id: 'ayurveda-3-day', days: 3, label: 'Short reset', usd: 690, plus: false,
      name: '3-Day Ayurveda Short Reset', short: 'A short, restorative pause: daily massage, yoga and light Ayurvedic meals.',
      img: 'frontend/assets/images/wellness.webp', alt: 'A woman doing yoga on a deck overlooking a lake', focus: 'Stress relief and sleep',
      lead: 'Three days to slow down, switch off and reset.',
      overview: ['A compact stay for anyone short on time: an arrival consultation, a daily oil massage and gentle movement, with the rest of the day left open.', 'It suits a first Ayurveda experience, or a pause between two journeys.'],
      treatments: [['Arrival consultation', 'A conversation with the retreat practitioner about your energy, sleep and any needs, so the days are shaped around you.'], ['Abhyanga massage', 'A warm herbal-oil massage, repeated daily, to ease tension.'], ['Shirodhara', 'A slow stream of warm oil over the forehead to settle the mind and help sleep.'], ['Yoga and pranayama', 'Gentle morning practice suited to every level.']],
      inclusions: ['Two nights at a Kerala retreat, with all meals', 'Arrival consultation with an Ayurvedic practitioner', 'Daily Abhyanga massage and one Shirodhara session'] }),
    program({ id: 'ayurveda-5-day', days: 5, label: 'Gentle unwind', usd: 1090, plus: false,
      name: '5-Day Ayurveda Gentle Unwind', short: 'Five days of massage, steam therapy, yoga and slow, nourishing food.',
      img: U(IMG.leaf, 800, 900), alt: 'A Kerala breakfast served on a banana leaf', focus: 'Relaxation and restorative therapy',
      lead: 'Enough time for the body to let go.',
      overview: ['Five days with a steady daily rhythm: morning practice, a treatment in the late morning and a long, unhurried afternoon.', 'By the third day most guests find sleep deeper and the pace of the mind slower.'],
      treatments: [['Daily consultation check-in', 'A short daily visit with the practitioner to adjust treatments as you settle.'], ['Abhyanga and Swedana', 'Herbal-oil massage followed by gentle herbal steam.'], ['Shirodhara', 'Two sessions of warm-oil therapy for the head and mind.'], ['Pizhichil or Udvarthana', 'A rhythmic oil bath or a herbal-powder massage, chosen with your practitioner.'], ['Yoga and meditation', 'Morning practice and an evening guided stillness.']],
      inclusions: ['Four nights at a Kerala retreat, with all meals', 'Daily Ayurvedic treatment of about 60 to 75 minutes', 'Guided meditation each evening'] }),
    program({ id: 'ayurveda-7-day', days: 7, label: 'Rest and restore', usd: 1490, plus: false,
      name: '7-Day Ayurveda Rest and Restore', short: 'A full week of personalised therapies, yoga and seasonal Kerala food.',
      img: U(IMG.boat, 800, 900), alt: 'A houseboat on a quiet lagoon', focus: 'Joint, mobility and sleep support',
      lead: 'A week that changes the pace you come home at.',
      overview: ['The classic length for an Ayurveda stay. Your practitioner designs a plan on day one and refines it as the week goes on.', 'Treatments build gradually, and there is time between each for rest, reading, or the water.'],
      treatments: [['Personalised treatment plan', 'Set at your arrival consultation and reviewed midweek.'], ['Abhyanga, Swedana and Shirodhara', 'The core sequence of oil massage, steam and warm-oil therapy.'], ['Njavara Kizhi', 'Warm rice-and-herb poultice massage, often used for joint comfort and mobility.'], ['Nasyam and herbal compress', 'Gentle head, neck and shoulder therapies for tension.'], ['Yoga, pranayama and meditation', 'Daily practice with a local teacher.']],
      inclusions: ['Six nights at a Kerala retreat, with all meals', 'Personalised Ayurvedic treatment plan with daily therapies', 'A cooking demonstration of Ayurvedic Kerala dishes'] }),
    program({ id: 'ayurveda-10-day', days: 10, label: 'Deeper retreat', usd: 2090, plus: false,
      name: '10-Day Ayurveda Deeper Retreat', short: 'Ten days of structured therapy for a deeper, more lasting reset.',
      img: U(IMG.gardens, 800, 900), alt: 'Tea gardens of the Kannan Devan hills', focus: 'Panchakarma-style detox consultation',
      lead: 'Longer treatments, deeper rest, and time for them to settle.',
      overview: ['Ten days allow a structured course: preparation, therapy and a gentle return to normal food and routine.', 'A practitioner guides each stage and adjusts the diet and treatments with you.'],
      treatments: [['Panchakarma-style consultation', 'A practitioner-led plan covering preparation, therapy and recovery, tailored to you.'], ['Snehapana and Abhyanga', 'Preparatory oil therapies followed by daily oil massage.'], ['Swedana and Pizhichil', 'Steam and warm-oil bath therapies.'], ['Dietary guidance', 'Simple, light meals that change as the programme progresses.'], ['Yoga, pranayama and meditation', 'Daily practice, softer in the middle days.']],
      inclusions: ['Nine nights at a Kerala retreat, with all meals', 'Practitioner-led programme with daily therapies and reviews', 'A take-home routine for diet, sleep and movement'] }),
    program({ id: 'ayurveda-14-day', days: 14, label: 'Extended stay', usd: 2790, plus: true,
      name: '14+ Day Ayurveda Extended Stay', short: 'Two weeks or more of complete restoration, with plans shaped around you.',
      img: U(IMG.lighthouse, 800, 900), alt: 'A lighthouse above the palm-lined Kerala coast', focus: 'Post-treatment and long-term support',
      lead: 'For those who want to truly stop, and stay as long as it takes.',
      overview: ['Our longest stay, built for people who want the full course or a real break. Fourteen days is the starting length; you can extend by the day.', 'Your practitioner sets a phased plan, with rest days and short outings to keep the stay light.'],
      treatments: [['Phased treatment plan', 'Consultation, therapy and recovery phases, reviewed every few days.'], ['Full Panchakarma-style sequence', 'Oil, steam and cleansing therapies guided by your practitioner.'], ['Targeted therapies', 'Choose from joint, back, sleep and stress-focused treatments.'], ['Rest-day outings', 'Short, easy trips to a local market, temple or beach.'], ['Departure plan', 'A written routine to carry the benefits home.']],
      inclusions: ['Thirteen nights at a Kerala retreat, with all meals', 'Phased, practitioner-led programme with regular reviews', 'Easy rest-day outings with a local guide', 'Extension by the day, subject to availability'] })
  ];

  /* the Kerala Wellness Retreat comes straight from the travel catalog */
  function retreatEntries() {
    if (!C || !C.order) return [];
    return C.order.map(function (s) { return C.get(s); }).filter(function (t) { return t && t.cats.split(' ').indexOf('wellness') > -1; }).map(function (t) {
      return { id: t.slug, source: 'catalog', slug: t.slug, tourLike: t, usd: t.usd, days: t.nights + 1, nights: t.nights, plus: false, label: 'Seafront retreat',
        name: t.name, short: t.short, img: t.card, alt: t.heroAlt || t.name, hero: t.hero, dest: t.dest, focus: 'Yoga, rest and restorative meals', lead: t.lead, overview: t.overview,
        treatments: [['Daily yoga and breathing', 'Morning sessions at first light with local teachers.'], ['Spa time and quiet gardens', 'Unscheduled afternoons for spa treatments, rest and reading.'], ['Seasonal Kerala meals', 'Long, restorative lunches built around what grows nearby.'], ['Daily planner check-in', 'A short daily conversation to adjust the rhythm of your stay.']],
        inclusions: t.include, glance: t.glance, gallery: t.gallery, /* accom: ACCOM, (tiers disabled) */ note: NOTE, sampleDay: SAMPLE_DAY };
    });
  }
  /* register each Ayurveda program with the catalog (booking only, not in the travel lists), so booking,
     the quote, GST, the submit step and My bookings treat it exactly like a travel package */
  if (C && C.registerHidden) P.forEach(function (p) {
    C.registerHidden({ slug: p.id, name: p.name, nights: p.nights, usd: p.usd, inr: p.usd * 88, region: 'Wellness', cats: 'wellness-program',
      dest: p.dest, short: p.short, card: p.img, hero: p.img, heroAlt: p.alt, days: [], wellnessProgram: true });
  });
  var list = P.concat(retreatEntries());   /* 3 / 5 / 7 / 10 / 14+ day programs, then the catalog retreat */

  if (C && C.db) {
    list = w.LUXY_DB.packages.filter(function (t) { return t.type === 'wellness'; }).map(function (t) {
      return { id: t.slug, slug: t.slug, source: 'db', category: t.category, tourLike: t, usd: t.usd, days: t.days_count, nights: t.nights, plus: false,
        label: t.badge, name: t.name, short: t.short, img: t.card, hero: t.hero, alt: t.name, dest: t.dest, focus: t.focus, lead: t.lead, overview: t.overview,
        treatments: t.days.map(function (d) { return [d.t, d.s]; }), inclusions: t.include, exclude: t.exclude, glance: t.facts, note: t.treatmentNote || NOTE, sampleDay: SAMPLE_DAY };
    });
  }

  function tierUsd(p, tier) { return C.priceForTier(p.tourLike, tier || BASE_TIER).usd; }
  /* tiers disabled: no &tier= is sent any more
  function bookHref(p, tier) {
    if (p.source === 'catalog') return w.LuxyUrl.to('tour-detail?package=' + encodeURIComponent(p.slug) + '&tier=' + encodeURIComponent(tier));
    return w.LuxyUrl.to('booking?package=' + encodeURIComponent(p.id) + '&tier=' + encodeURIComponent(tier));
  } */
  function bookHref(p) {
    if (p.source === 'catalog') return w.LuxyUrl.to('tour-detail?package=' + encodeURIComponent(p.slug));
    /* same booking form as the travel packages and combos */
    return w.LuxyUrl.to('booking?package=' + encodeURIComponent(p.id));
  }
  w.LuxyWellness = {
    list: list, /* tiers: ACCOM, (tiers disabled) */ sampleDay: SAMPLE_DAY, tierUsd: tierUsd, bookHref: bookHref,
    get: function (id) { return list.filter(function (p) { return p.id === id; })[0] || null; },
    /* tiers disabled: listing cards open the package page directly (was wellness-tiers?package=<id>) */
    href: function (p) { return w.LuxyUrl.to('wellness-package?package=' + encodeURIComponent(p.id)); },
    detailHref: function (p) { return w.LuxyUrl.to('wellness-package?package=' + encodeURIComponent(p.id)); }
  };
})(window);
