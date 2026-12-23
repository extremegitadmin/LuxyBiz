/* Travel + Wellness Combos page. This is the combo selector that used to live on the home page, moved unchanged:
   same options, same estimate (LuxyCatalog.comboEstimate holds the original formula), same "Choose a package" state.
   Only the last step changed: "Continue to booking" now opens the standard booking checkout (booking),
   carrying the travel package, tier and Ayurveda days, so quote, GST, insurance and the submit step are the same as every other package. */
(function(){
  var $=function(s,c){return (c||document).querySelector(s)};

  /* TIERS DISABLED: the tier selector is commented out in the page; the base (silver) rate is used for the estimate.
  var comboPackage=$('#combo-package'),comboTier=$('#combo-tier'),comboAyurveda=$('#combo-ayurveda'); */
  var comboPackage=$('#combo-package'),comboAyurveda=$('#combo-ayurveda'),comboTier={value:'silver'};
  var comboDays=$('#combo-days-total'),comboPrice=$('#combo-price-total'),comboRequest=$('#combo-request');
  if(comboPackage&&comboAyurveda){
    window.LuxyCatalog.order.forEach(function(slug){
      var tour=window.LuxyCatalog.get(slug),option=document.createElement('option');
      option.value=slug;option.textContent=tour.name;comboPackage.appendChild(option);
    });
    /* arriving from the booking page's "Back" link restores the previous choice */
    var q=new URLSearchParams(location.search);
    if(window.LuxyCatalog.get(q.get('package')))comboPackage.value=q.get('package');
    /* if(['silver','gold','platinum'].indexOf(q.get('tier'))>-1)comboTier.value=q.get('tier'); (tiers disabled) */
    if(window.LuxyCatalog.comboDays.indexOf(+q.get('wellness'))>-1)comboAyurveda.value=q.get('wellness');
    function updateCombo(){
      var tour=window.LuxyCatalog.get(comboPackage.value),wellnessDays=+comboAyurveda.value;
      if(!tour){comboDays.textContent='Choose a package';comboPrice.textContent='Choose a package';return}
      var est=window.LuxyCatalog.comboEstimate(tour,comboTier.value,wellnessDays);
      comboDays.textContent=est.totalDays+' days ('+est.travelDays+' travel + '+wellnessDays+' Ayurveda)';
      comboPrice.textContent=window.LuxyCurrency.formatUSD(est.usd);
    }
    [comboPackage,comboAyurveda].forEach(function(select){select.addEventListener('change',updateCombo)});
    document.addEventListener('luxybiz:currency-changed',updateCombo);
    document.addEventListener('luxybiz:exchange-rate-updated',updateCombo);
    window.LuxyCatalog.exchangeRateReady.then(updateCombo);
    updateCombo();
    comboRequest.addEventListener('click',function(){
      var tour=window.LuxyCatalog.get(comboPackage.value);
      if(!tour){comboPackage.focus();return}
      var params=new URLSearchParams({
        package:tour.slug,
        /* tier:comboTier.value, (tiers disabled) */
        wellness:String(comboAyurveda.value),
        currency:document.documentElement.getAttribute('data-cur')||'usd'
      });
      location.href=window.LuxyUrl.to('booking?'+params.toString());
    });
  }
})();
