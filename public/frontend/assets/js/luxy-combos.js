/* =========================================================
   LuxyCombos: the demo Travel + Wellness combo packages shown on the Combos pages.
   Each combo is one catalog travel package followed by one Ayurveda program (3, 5, 7, 10 or 14+ days),
   so it reuses what already exists: the travel package (js/luxy-catalog.js), the Ayurveda program (js/luxy-wellness.js),
   the combo estimate (LuxyCatalog.comboEstimate) and the standard booking form (booking?package=<travel>&wellness=<days>).
   To add a combo, add one line to DEFS below. All names and copy are demo content: replace with your packages API.
   Load after js/luxy-catalog.js and js/luxy-wellness.js.
   ========================================================= */
(function (w) {
  'use strict';
  var C = w.LuxyCatalog, W = w.LuxyWellness;

  // TIERS DISABLED (client request): the Silver / Gold / Platinum categories are commented out for combo packages.
  // Remove the leading "// " from the lines below (and in combo-package.js, combo-tiers.js, travel-wellness-combos.js) to bring them back.
  // var TIERS = {
  //   silver: ['Silver Comfort', 'Essential services across both parts of your journey, at a comfortable pace.'],
  //   gold: ['Gold Premium', 'Enhanced inclusions and personalised service across the journey and the programme.'],
  //   platinum: ['Platinum Signature', 'Our top tier, with priority planning and service from arrival to departure.']
  // };
  /* Prices are still calculated from the base (Silver) rate, so every combo shows one price and the booking form keeps working. */
  var BASE_TIER = 'silver';
  var NOTE = 'Wellness stays are for rest and restoration and are not a substitute for medical care. Any Ayurvedic consultation is arranged with a qualified practitioner, and you can share health needs when you book.';

  /* id, travel package slug, Ayurveda days, badge, name, short line, lead line, overview paragraphs */
  var DEFS = [
    { id: 'munnar-hills-and-ayurveda-unwind', travel: 'munnar-mist-tea-trails', days: 5, label: 'Highlands + Ayurveda',
      name: 'Munnar Tea Hills + Ayurveda Gentle Unwind',
      short: 'Slow tea-estate mornings in the hills, then five days of massage, steam and yoga.',
      lead: 'Walk the cloud line, then let the body unwind.',
      overview: ['Begin in the cool hills of Munnar with estate walks, a planter’s bungalow and long, unhurried meals. Then travel down to a Kerala retreat for five days of Ayurveda: oil massage, herbal steam and gentle yoga.', 'The two halves are planned together, so the pace slows as you go and you arrive home rested rather than rushed.'] },
    { id: 'backwaters-and-ayurveda-short-reset', travel: 'alleppey-private-houseboat-escape', days: 3, label: 'Backwaters + Ayurveda',
      name: 'Backwaters Houseboat + Ayurveda Short Reset',
      short: 'A private houseboat on the lagoons, followed by a three-day Ayurveda reset.',
      lead: 'Drift first, then restore.',
      overview: ['Spend four nights on a private houseboat with its own crew and cook, then move to a quiet retreat for a compact three-day reset with a daily oil massage, Shirodhara and morning yoga.', 'It is a good fit if you have a week or so and want both a change of scene and real rest.'] },
    { id: 'varkala-coast-and-ayurveda-restore', travel: 'varkala-cliffside-calm', days: 7, label: 'Coast + Ayurveda',
      name: 'Varkala Cliffs + Ayurveda Rest and Restore',
      short: 'Cliff-top sea air in Varkala, then a full week of personalised Ayurveda.',
      lead: 'Sea air, then a week that changes your pace.',
      overview: ['Five nights on the red cliffs of Varkala, with a beach path below and nothing urgent on the plan. After that, a full week of personalised Ayurvedic therapies, yoga and seasonal Kerala food.', 'Your practitioner designs the plan on arrival and adjusts it as the week goes on.'] },
    { id: 'temple-towns-and-ayurveda-unwind', travel: 'heritage-and-temple-towns', days: 5, label: 'Culture + Ayurveda',
      name: 'Heritage Temple Towns + Ayurveda Gentle Unwind',
      short: 'Old temple towns and living traditions, then five days of quiet restoration.',
      lead: 'Stories first, stillness after.',
      overview: ['Travel through northern Kerala’s heritage towns, markets and temple festivals with a local guide, then settle into five days of gentle Ayurveda to let it all sink in.', 'Modest dress is needed in temples; your planner will brief you before you travel.'] },
    { id: 'grand-loop-and-ayurveda-deeper-retreat', travel: 'highlands-to-backwaters-grand-loop', days: 10, label: 'Grand journey + Ayurveda',
      name: 'Highlands to Backwaters Grand Loop + Ayurveda Deeper Retreat',
      short: 'The full highlands-to-backwaters loop, then a ten-day structured Ayurveda course.',
      lead: 'Our longest combination, for a real break.',
      overview: ['Nine nights from the tea hills to the backwaters, followed by a ten-day practitioner-led programme with preparation, therapy and a gentle return to normal food and routine.', 'Best for guests with two to three weeks to give.'] },
    { id: 'munnar-hills-and-ayurveda-extended', travel: 'munnar-mist-tea-trails', days: 14, plus: true, label: 'Highlands + Ayurveda',
      name: 'Munnar Tea Hills + Ayurveda Extended Stay',
      short: 'A short hill escape followed by two weeks or more of complete restoration.',
      lead: 'For those who want to truly stop.',
      overview: ['Five nights in the Munnar hills, then fourteen days or more of phased Ayurveda with regular reviews, rest-day outings and a written routine to carry home.', 'The Ayurveda part can be extended by the day, subject to availability.'] }
  ];

  var list = [];
  if (C && W) DEFS.forEach(function (d) {
    var tour = C.get(d.travel), prog = W.get('ayurveda-' + d.days + '-day');
    if (!tour || !prog) return;
    var nights = tour.nights + d.days, plus = !!d.plus, seen = {}, inc = [];
    tour.include.concat(prog.inclusions).forEach(function (x) { if (!seen[x]) { seen[x] = 1; inc.push(x); } });
    list.push({
      id: d.id, name: d.name, short: d.short, lead: d.lead, label: d.label, overview: d.overview,
      travel: tour, program: prog, wellnessDays: d.days, plus: plus,
      days: nights + 1, nights: nights, travelDays: tour.nights + 1,
      img: tour.card, hero: tour.hero, alt: tour.heroAlt || tour.name, dest: tour.dest + ' and the Kerala coast',
      inclusions: inc, exclude: tour.exclude, note: NOTE
    });
  });

  if (C && C.db) {
    list = w.LUXY_DB.packages.filter(function (t) { return t.type === 'combo'; }).map(function (t) {
      return { id: t.slug, category: t.category, db: true, name: t.name, short: t.short, lead: t.lead, label: t.badge, overview: t.overview,
        travel: t, program: { treatments: t.facts }, days: t.days_count, nights: t.nights, plus: false,
        img: t.card, hero: t.hero, alt: t.name, dest: t.dest, inclusions: t.include, exclude: t.exclude, note: NOTE };
    });
  }

  function tierUsd(c, tier) { if (c.db) return C.priceForTier(c.travel, 'silver').usd; return C.comboEstimate(c.travel, tier || BASE_TIER, c.wellnessDays).usd; }
  w.LuxyCombos = {
    list: list, /* tiers: TIERS, (tiers disabled) */ tierUsd: tierUsd, note: NOTE,
    get: function (id) { return list.filter(function (c) { return c.id === id; })[0] || null; },
    /* tiers disabled: listing cards open the combo page directly (was combo-tiers?combo=<id>) */
    href: function (c) { return w.LuxyUrl.to('combo-package?combo=' + encodeURIComponent(c.id)); },
    detailHref: function (c, tier) { return w.LuxyUrl.to('combo-package?combo=' + encodeURIComponent(c.id) + (tier ? '&tier=' + encodeURIComponent(tier) : '')); }
  };
})(window);
