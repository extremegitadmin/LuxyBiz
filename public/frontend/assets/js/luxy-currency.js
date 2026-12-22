(function (w) {
  'use strict';
  var countries = [
    ['AU', 'Australia', 'AUD'], ['AT', 'Austria', 'EUR'], ['BE', 'Belgium', 'EUR'],
    ['CA', 'Canada', 'CAD'], ['CH', 'Switzerland', 'CHF'], ['CY', 'Cyprus', 'EUR'],
    ['DE', 'Germany', 'EUR'], ['EE', 'Estonia', 'EUR'], ['ES', 'Spain', 'EUR'],
    ['FI', 'Finland', 'EUR'], ['FR', 'France', 'EUR'], ['GB', 'United Kingdom', 'GBP'],
    ['GR', 'Greece', 'EUR'], ['IE', 'Ireland', 'EUR'], ['IN', 'India', 'INR'],
    ['IT', 'Italy', 'EUR'], ['JP', 'Japan', 'JPY'], ['LT', 'Lithuania', 'EUR'],
    ['LU', 'Luxembourg', 'EUR'], ['LV', 'Latvia', 'EUR'], ['MT', 'Malta', 'EUR'],
    ['NL', 'Netherlands', 'EUR'], ['NZ', 'New Zealand', 'NZD'], ['PT', 'Portugal', 'EUR'],
    ['SG', 'Singapore', 'SGD'], ['SI', 'Slovenia', 'EUR'], ['SK', 'Slovakia', 'EUR'],
    ['US', 'United States', 'USD'], ['AE', 'United Arab Emirates', 'AED']
  ];
  var byCode = {};
  countries.forEach(function (country) { byCode[country[0]] = country; });
  var key = 'luxy.currencyPreference';
  var CAT = w.LuxyCatalog;
  var API = w.LuxyApi;
  var country = 'IN';   /* default currency: INR */
  var currency = 'INR';
  var pickerSequence = 0;
  var userChangedCountry = false;

  /* Currencies offered in the header selector. Each maps to a representative country because the
     saved preference (and the account profile) is a country + its currency pair. */
  var currencyOptions = [
    ['INR', 'Indian Rupee', '\u20B9', 'IN'],
    ['USD', 'US Dollar', '$', 'US'],
    ['GBP', 'British Pound', '\u00A3', 'GB'],
    ['EUR', 'Euro', '\u20AC', 'DE']
  ];
  var currencyById = {};
  currencyOptions.forEach(function (item) { currencyById[item[0]] = item; });
  var GLOBE = '<svg class="globe" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c2.6 2.6 4 5.7 4 9s-1.4 6.4-4 9c-2.6-2.6-4-5.7-4-9s1.4-6.4 4-9z"/></svg>';

  function readSaved() {
    try {
      var value = JSON.parse(localStorage.getItem(key) || 'null');
      if (value && byCode[value.country]) return value.country;
    } catch (error) {
      console.error('Could not read the saved country preference:', error);
    }
    return '';
  }
  function savedWasAuto() {
    try {
      var value = JSON.parse(localStorage.getItem(key) || 'null');
      return !!(value && value.auto);
    } catch (error) {
      return false;
    }
  }
  function writeSaved(auto) {
    try {
      localStorage.setItem(key, JSON.stringify({ country: country, currency: currency, auto: !!auto }));
    } catch (error) {
      console.error('Could not save the country preference:', error);
    }
  }
  function renderSelect(select) {
    select.innerHTML = '';
    countries.slice().sort(function (a, b) { return a[1].localeCompare(b[1]); }).forEach(function (item) {
      var option = document.createElement('option');
      option.value = item[0];
      option.textContent = item[1] + ' (' + item[2] + ')';
      select.appendChild(option);
    });
    select.value = country;
  }
  function enhanceSelect(select) {
    if (select.dataset.countryEnhanced) return;
    var picker = select.closest('.country-picker');
    if (!picker) {
      picker = document.createElement('div');
      picker.className = 'country-picker country-picker-field';
      select.parentNode.insertBefore(picker, select);
      picker.appendChild(select);
    }

    select.classList.add('country-source');
    select.setAttribute('aria-hidden', 'true');
    select.tabIndex = -1;
    var id = 'country-options-' + (++pickerSequence);
    var trigger = document.createElement('button');
    trigger.type = 'button';
    trigger.className = 'country-trigger';
    trigger.setAttribute('data-country-trigger', '');
    trigger.setAttribute('aria-haspopup', 'listbox');
    trigger.setAttribute('aria-expanded', 'false');
    trigger.setAttribute('aria-controls', id);
    trigger.innerHTML = '<span class="country-name" data-country-name></span>' +
      '<span class="country-code" data-country-currency></span>' +
      '<svg class="country-chevron" viewBox="0 0 16 16" aria-hidden="true"><path d="m3.5 6 4.5 4 4.5-4"/></svg>';

    var menu = document.createElement('div');
    menu.id = id;
    menu.className = 'country-menu';
    menu.setAttribute('role', 'listbox');
    menu.setAttribute('aria-label', 'Choose country and currency');
    countries.slice().sort(function (a, b) { return a[1].localeCompare(b[1]); }).forEach(function (item) {
      var option = document.createElement('button');
      option.type = 'button';
      option.className = 'country-option';
      option.dataset.countryOption = item[0];
      option.setAttribute('role', 'option');
      option.setAttribute('aria-selected', 'false');
      var name = document.createElement('span');
      name.className = 'country-option-name';
      name.textContent = item[1];
      var code = document.createElement('span');
      code.className = 'country-option-code';
      code.textContent = item[2];
      option.appendChild(name);
      option.appendChild(code);
      menu.appendChild(option);
    });
    picker.appendChild(trigger);
    picker.appendChild(menu);
    select.dataset.countryEnhanced = 'true';
    updatePicker(select);
  }
  function updatePicker(select) {
    var selected = byCode[select.value], picker = select.closest('.country-picker');
    if (!selected || !picker) return;
    var trigger = picker.querySelector('[data-country-trigger]');
    if (trigger) {
      trigger.querySelector('[data-country-name]').textContent = selected[1];
      trigger.querySelector('[data-country-currency]').textContent = selected[2];
      trigger.setAttribute('aria-label', 'Country and currency: ' + selected[1] + ', ' + selected[2]);
    }
    picker.querySelectorAll('[data-country-option]').forEach(function (option) {
      var active = option.dataset.countryOption === select.value;
      option.setAttribute('aria-selected', String(active));
      option.classList.toggle('selected', active);
    });
  }
  function closePicker(picker, restoreFocus) {
    picker.classList.remove('open');
    var trigger = picker.querySelector('[data-country-trigger]');
    if (!trigger) return;
    trigger.setAttribute('aria-expanded', 'false');
    if (restoreFocus) trigger.focus();
  }
  function openPicker(picker) {
    document.querySelectorAll('.country-picker.open').forEach(function (item) {
      if (item !== picker) closePicker(item, false);
    });
    picker.classList.add('open');
    var trigger = picker.querySelector('[data-country-trigger]');
    trigger.setAttribute('aria-expanded', 'true');
  }
  function syncCurrencyPickers() {
    var info = currencyById[currency];
    document.querySelectorAll('.currency-picker').forEach(function (picker) {
      var code = picker.querySelector('[data-currency-code]');
      if (code) code.textContent = currency;
      var trigger = picker.querySelector('[data-currency-trigger]');
      if (trigger) trigger.setAttribute('aria-label', 'Currency: ' + (info ? info[1] + ' (' + currency + ')' : currency) + '. Change currency');
      picker.querySelectorAll('[data-currency-option]').forEach(function (option) {
        var active = option.dataset.currencyOption === currency;
        option.setAttribute('aria-selected', String(active));
        option.classList.toggle('selected', active);
      });
    });
  }
  function syncSelects() {
    document.querySelectorAll('[data-country-select]').forEach(function (select) {
      if (!select.options.length) renderSelect(select);
      enhanceSelect(select);
      select.value = country;
      updatePicker(select);
    });
    syncCurrencyPickers();
  }
  function saveProfilePreference() {
    var store = w.LuxyStore;
    if (store && store.current() && typeof store.updateCurrencyPreference === 'function') {
      var result = store.updateCurrencyPreference(country, currency);
      if (!result.ok) console.error('Could not save the country preference to the account profile.');
    }
  }
  function showPreferenceStatus(message) {
    var picker = document.querySelector('.country-picker');
    if (!picker) return;
    var status = picker.querySelector('.country-preference-status');
    if (!status) {
      status = document.createElement('span');
      status.className = 'country-preference-status';
      status.setAttribute('role', 'status');
      status.setAttribute('aria-live', 'polite');
      status.style.cssText = 'position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0';
      picker.appendChild(status);
    }
    status.textContent = message;
  }
  function saveBackendPreference() {
    if (!API || !API.isAvailable('saveCountryCurrencyPreference')) return;
    API.saveCountryCurrencyPreference({ country: country, currency: currency }).then(function (result) {
      if (result && result.saved === false) throw new Error('The backend did not save the country preference.');
      showPreferenceStatus('');
    }).catch(function (error) {
      showPreferenceStatus('Your country and currency preference could not be saved to your account. Please update it again in Account Settings.');
      console.error('Could not save country and currency preference:', error);
    });
  }
  function setCountry(code, persistProfile, auto) {
    if (!byCode[code]) return;
    country = code;
    currency = byCode[code][2];
    document.documentElement.setAttribute('data-cur', currency.toLowerCase());
    writeSaved(auto);
    syncSelects();
    if (persistProfile) {
      saveProfilePreference();
      if (w.LuxyStore && w.LuxyStore.current()) saveBackendPreference();
    }
    document.dispatchEvent(new CustomEvent('luxybiz:currency-changed', {
      detail: { country: country, currency: currency }
    }));
  }
  /* ---- currency selector (globe + code): INR, USD, GBP, EUR ---- */
  var currencyCountry = {};
  currencyOptions.forEach(function (item) { currencyCountry[item[0]] = item[3]; });
  function createCurrencyPicker() {
    var id = 'currency-options-' + (++pickerSequence);
    var picker = document.createElement('div');
    picker.className = 'country-picker currency-picker';
    var options = currencyOptions.map(function (item) {
      return '<button type="button" class="country-option" role="option" aria-selected="false" data-currency-option="' + item[0] + '">' +
        '<span class="currency-sym" aria-hidden="true">' + item[2] + '</span>' +
        '<span class="country-option-name">' + item[1] + '</span>' +
        '<span class="country-option-code">' + item[0] + '</span></button>';
    }).join('');
    picker.innerHTML =
      '<button type="button" class="country-trigger" data-country-trigger data-currency-trigger aria-haspopup="listbox" aria-expanded="false" aria-controls="' + id + '">' +
        GLOBE + '<span class="currency-code" data-currency-code></span>' +
        '<svg class="country-chevron" viewBox="0 0 16 16" aria-hidden="true"><path d="m3.5 6 4.5 4 4.5-4"/></svg></button>' +
      '<div class="country-menu" id="' + id + '" role="listbox" aria-label="Choose currency">' + options + '</div>';
    return picker;
  }
  /* A currency maps to a country because the preference is saved as a country + currency pair. If the
     current country already uses that currency (for example France for EUR) it is kept. */
  function setCurrency(code, persistProfile, auto) {
    if (!currencyById[code]) return;
    var keep = byCode[country] && byCode[country][2] === code;
    setCountry(keep ? country : currencyCountry[code], persistProfile, auto);
  }
  function injectHeaderSelector() {
    document.querySelectorAll('[data-currency-picker]').forEach(function (slot) {
      if (!slot.querySelector('.currency-picker')) slot.appendChild(createCurrencyPicker());
    });
    if (document.querySelector('.currency-picker')) return;
    /* checkout and portal top bars have no slot: place the selector in the bar */
    [document.querySelector('.booking-header'), document.querySelector('.mtop')].forEach(function (container) {
      if (!container || container.querySelector('.currency-picker')) return;
      container.insertBefore(createCurrencyPicker(), container.children.length > 1 ? container.lastElementChild : null);
    });
  }

  /* ---- automatic country / currency detection (prepared, not wired to any service) ----
     The backend resolves the visitor's country from their IP and exposes detectCountryCurrency through
     window.LuxyBackendApi (see js/luxy-api.js). Detection never overrides a choice the visitor made, and a
     country whose currency is not INR / USD / GBP / EUR leaves the INR default in place. */
  function hasManualChoice() {
    return userChangedCountry || !!(w.LuxyStore && w.LuxyStore.current()) || (!!readSaved() && !savedWasAuto());
  }
  function applyDetected(detected) {
    if (!detected || hasManualChoice()) return false;
    var code = String(detected.country || '').toUpperCase();
    var detectedCurrency = String(detected.currency || '').toUpperCase();
    if (byCode[code] && currencyById[byCode[code][2]]) { setCountry(code, false, true); return true; }
    if (currencyById[detectedCurrency]) { setCurrency(detectedCurrency, false, true); return true; }
    return false;
  }
  function rate(code) {
    if (code === 'USD') return 1;
    return CAT && typeof CAT.getExchangeRate === 'function' ? CAT.getExchangeRate(code) : null;
  }
  function convert(amountUSD, code) {
    var exchange = rate(code || currency);
    return exchange === null || !Number.isFinite(Number(amountUSD)) ? null : Number(amountUSD) * exchange;
  }
  function format(amountUSD, code) {
    code = code || currency;
    var amount = convert(amountUSD, code);
    if (amount === null) return code + ' rate unavailable';
    try {
      return new Intl.NumberFormat(undefined, {
        style: 'currency',
        currency: code,
        maximumFractionDigits: code === 'INR' || code === 'JPY' ? 0 : 2
      }).format(amount);
    } catch (error) {
      console.error('Could not format the package price:', error);
      return code + ' ' + amount.toLocaleString();
    }
  }

  var savedCountry = readSaved();
  var signedIn = w.LuxyStore && w.LuxyStore.current();
  if (signedIn && byCode[signedIn.country]) country = signedIn.country;
  else if (savedCountry) country = savedCountry;
  currency = byCode[country][2];
  document.documentElement.setAttribute('data-cur', currency.toLowerCase());

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function () {
      injectHeaderSelector();
      syncSelects();
    });
  } else {
    injectHeaderSelector();
    syncSelects();
  }
  document.addEventListener('change', function (event) {
    var select = event.target.closest('[data-country-select]');
    if (!select) return;
    userChangedCountry = true;
    setCountry(select.value, select.dataset.countrySelect === 'header');
  });
  document.addEventListener('click', function (event) {
    var currencyOption = event.target.closest('[data-currency-option]');
    if (currencyOption) {
      userChangedCountry = true;
      setCurrency(currencyOption.dataset.currencyOption, true);
      closePicker(currencyOption.closest('.country-picker'), true);
      return;
    }
    var option = event.target.closest('[data-country-option]');
    if (option) {
      var picker = option.closest('.country-picker');
      var select = picker.querySelector('[data-country-select]');
      userChangedCountry = true;
      setCountry(option.dataset.countryOption, select.dataset.countrySelect === 'header');
      closePicker(picker, true);
      return;
    }
    var trigger = event.target.closest('[data-country-trigger]');
    if (trigger) {
      var targetPicker = trigger.closest('.country-picker');
      if (targetPicker.classList.contains('open')) closePicker(targetPicker, false);
      else openPicker(targetPicker);
      return;
    }
    document.querySelectorAll('.country-picker.open').forEach(function (picker) {
      if (!picker.contains(event.target)) closePicker(picker, false);
    });
  });
  document.addEventListener('focusin', function (event) {
    document.querySelectorAll('.country-picker.open').forEach(function (picker) {
      if (!picker.contains(event.target)) closePicker(picker, false);
    });
  });
  document.addEventListener('keydown', function (event) {
    var picker = event.target.closest('.country-picker');
    if (!picker) return;
    if (event.key === 'Escape' && picker.classList.contains('open')) {
      event.preventDefault();
      closePicker(picker, true);
      return;
    }
    var options = [].slice.call(picker.querySelectorAll('[data-country-option],[data-currency-option]'));
    var index = options.indexOf(event.target);
    if (event.key === 'ArrowDown' && event.target.matches('[data-country-trigger]')) {
      event.preventDefault();
      openPicker(picker);
      options[0].focus();
    } else if (index > -1 && (event.key === 'ArrowDown' || event.key === 'ArrowUp')) {
      event.preventDefault();
      options[(index + (event.key === 'ArrowDown' ? 1 : -1) + options.length) % options.length].focus();
    } else if (index > -1 && event.key === 'Home') {
      event.preventDefault();
      options[0].focus();
    } else if (index > -1 && event.key === 'End') {
      event.preventDefault();
      options[options.length - 1].focus();
    }
  });
  w.LuxyCurrency = {
    countries: countries,
    currentCountry: function () { return country; },
    currentCurrency: function () { return currency; },
    currencyForCountry: function (code) { return byCode[code] ? byCode[code][2] : 'USD'; },
    setCountry: setCountry,
    setCurrency: setCurrency,
    supportedCurrencies: currencyOptions.map(function (item) { return item[0]; }),
    applyDetected: applyDetected,
    convertUSD: convert,
    formatUSD: format
  };
  if (!hasManualChoice() && API && API.isAvailable('detectCountryCurrency')) {
    API.detectCountryCurrency({}).then(applyDetected).catch(function (error) {
      console.error('Could not detect the visitor country and currency:', error);
    });
  }
  if (signedIn && API && API.isAvailable('getCountryCurrencyPreference')) {
    API.getCountryCurrencyPreference({}).then(function (preference) {
      if (userChangedCountry) return;
      if (!preference || !byCode[preference.country] ||
          preference.currency !== byCode[preference.country][2]) {
        throw new Error('The backend returned an invalid country and currency preference.');
      }
      setCountry(preference.country, false);
      saveProfilePreference();
    }).catch(function (error) {
      showPreferenceStatus('Your saved country and currency preference could not be loaded from your account.');
      console.error('Could not load country and currency preference:', error);
    });
  }
})(window);
