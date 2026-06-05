jQuery(document).ready(function($) {

    function getPhoneCountryCallingCode(country) {
        var codes = m4w_phone_input_params.phone_country_calling_codes || {};
        return codes[country] || '';
    }

    function formatPhoneDigits(value) {
        var digits = (value || '').replace(/\D/g, '');
        return digits.replace(/(\d{3})(?=\d)/g, '$1 ').trim();
    }

    function cleanNationalPhone(value) {
        return $.trim(value || '').replace(/\D/g, '').replace(/^0+/, '');
    }

    function getNsnRange(callingCode) {
        var ranges = m4w_phone_input_params.phone_nsn_ranges || {};
        return ranges[callingCode] || null;
    }

    function normalizePhoneToE164(value, country, selectedCallingCode) {
        var phone = $.trim(value || '').replace(/[^\d+]/g, '');

        if (!phone || phone.indexOf('+') > 0 || (phone.match(/\+/g) || []).length > 1) {
            return '';
        }

        if (phone.indexOf('00') === 0) {
            phone = '+' + phone.substring(2);
        } else if (phone.indexOf('+') !== 0 && selectedCallingCode) {
            phone = selectedCallingCode + cleanNationalPhone(phone);
        } else if (phone.indexOf('0') === 0) {
            var callingCode = getPhoneCountryCallingCode(country || m4w_phone_input_params.shop_country);
            if (!callingCode) {
                return '';
            }

            phone = callingCode + phone.replace(/^0+/, '');
        }

        if (!/^\+[1-9][0-9]{6,14}$/.test(phone)) {
            return '';
        }

        if (selectedCallingCode && phone.indexOf(selectedCallingCode) === 0) {
            var range = getNsnRange(selectedCallingCode);
            if (range) {
                var nsnLength = phone.length - selectedCallingCode.length;
                if (nsnLength < range[0] || nsnLength > range[1]) {
                    return '';
                }
            }
        }

        return phone;
    }

    function getNationalPhoneFromE164(value, callingCode) {
        var phone = $.trim(value || '').replace(/[^\d+]/g, '');

        if (phone.indexOf('00') === 0) {
            phone = '+' + phone.substring(2);
        }

        if (callingCode && phone.indexOf(callingCode) === 0) {
            return phone.substring(callingCode.length);
        }

        return cleanNationalPhone(value);
    }

    function buildPhonePrefixSelect($phone) {
        var codes = m4w_phone_input_params.phone_country_calling_codes || {};
        var countries = Object.keys(codes);

        if (!$phone.length || !countries.length || $('#billing_phone_calling_code_select').length) {
            return;
        }

        var selectedCountry = $('#billing_country').val() || m4w_phone_input_params.shop_country;
        var selectedCallingCode = getPhoneCountryCallingCode(selectedCountry) || getPhoneCountryCallingCode(m4w_phone_input_params.shop_country);
        var $hidden = $('#billing_phone_calling_code');

        if (!$hidden.length) {
            $hidden = $('<input>', {
                type: 'hidden',
                id: 'billing_phone_calling_code',
                name: 'billing_phone_calling_code'
            }).insertAfter($phone);
        }

        var $select = $('<select>', {
            id: 'billing_phone_calling_code_select',
            class: 'm4w-phone-prefix-select',
            'aria-label': m4w_phone_input_params.phone_prefix_label
        });

        countries.forEach(function(country) {
            var callingCode = codes[country];
            $('<option>', {
                value: callingCode,
                text: country + ' ' + callingCode,
                selected: callingCode === selectedCallingCode
            }).appendTo($select);
        });

        $phone.wrap('<span class="m4w-phone-input-wrapper"></span>');
        $phone.before($select);
        $hidden.val(selectedCallingCode);

        var nationalPhone = getNationalPhoneFromE164($phone.val(), selectedCallingCode);
        var formatted = formatPhoneDigits(nationalPhone);
        if (formatted !== $phone.val()) {
            $phone.val(formatted);
        }
    }

    function isBillingPhoneEmpty() {
        return !$.trim($('#billing_phone').val() || '');
    }

    function syncPhonePrefixFromCountry(force) {
        var $select = $('#billing_phone_calling_code_select');
        var $hidden = $('#billing_phone_calling_code');
        var countryCallingCode = getPhoneCountryCallingCode($('#billing_country').val() || m4w_phone_input_params.shop_country);

        if (!$select.length || !countryCallingCode) {
            return;
        }

        if (force || (!$select.data('userChanged') && isBillingPhoneEmpty())) {
            $select.val(countryCallingCode);
            $hidden.val(countryCallingCode);
        }
    }

    function cleanBillingPhoneField() {
        var $phone = $('#billing_phone');
        var cleaned = cleanNationalPhone($phone.val());
        var formatted = formatPhoneDigits(cleaned);

        if ($phone.val() !== formatted) {
            $phone.val(formatted);
        }
    }

    function setPhoneError(message) {
        var $phone = $('#billing_phone');
        if (!$phone.length) return;
        var $parent = $phone.closest('.form-row');
        $parent.find('.m4w-phone-validation-error').remove();
        if (message) {
            $('<span>', {
                class: 'm4w-phone-validation-error',
                text: message
            }).insertAfter($phone.closest('.m4w-phone-input-wrapper').length ? $phone.closest('.m4w-phone-input-wrapper') : $phone);
        }
    }

    function normalizeBillingPhoneField(setValidationClasses) {
        var $phone = $('#billing_phone');
        if (!$phone.length) {
            return;
        }

        var $parent = $phone.closest('.form-row');
        var normalized = normalizePhoneToE164(
            $phone.val(),
            $('#billing_country').val() || m4w_phone_input_params.shop_country,
            $('#billing_phone_calling_code').val()
        );

        if (normalized) {
            var nationalPhone = getNationalPhoneFromE164(normalized, $('#billing_phone_calling_code').val());
            $phone.val(formatPhoneDigits(nationalPhone));
            if (setValidationClasses) {
                $phone.trigger('change');
                $parent.removeClass('woocommerce-invalid woocommerce-invalid-required-field woocommerce-invalid-phone').addClass('woocommerce-validated');
            }
            setPhoneError('');
        } else if ($phone.val()) {
            if (setValidationClasses) {
                $parent.removeClass('woocommerce-validated').addClass('woocommerce-invalid');
            }
            setPhoneError(m4w_phone_input_params.invalid_phone_message);
        } else {
            setPhoneError('');
        }
    }

    buildPhonePrefixSelect($('#billing_phone'));
    syncPhonePrefixFromCountry(true);

    $(document).on('input', '#billing_phone', cleanBillingPhoneField);

    $(document).on('change', '#billing_phone_calling_code_select', function() {
        $(this).data('userChanged', true);
        $('#billing_phone_calling_code').val($(this).val());
        normalizeBillingPhoneField(true);
    });

    $(document).on('blur', '#billing_phone', function() {
        normalizeBillingPhoneField(true);
    });
    $(document).on('change', '#billing_country', function() {
        syncPhonePrefixFromCountry(false);
        if (isBillingPhoneEmpty()) {
            normalizeBillingPhoneField();
        }
    });

    $(document.body).on('updated_checkout', function() {
        buildPhonePrefixSelect($('#billing_phone'));
        syncPhonePrefixFromCountry(false);
        normalizeBillingPhoneField();
    });

    $(document.body).on('checkout_error', function() {
        normalizeBillingPhoneField(true);
    });
});
