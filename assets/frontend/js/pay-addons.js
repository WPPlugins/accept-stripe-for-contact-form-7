/******/ (() => { // webpackBootstrap
/******/ 	"use strict";
var __webpack_exports__ = {};

;// CONCATENATED MODULE: ./shared/utils.js
const copyString = (str) => {
  const el = document.createElement('textarea'); // Create a <textarea> element
  el.value = str; // Set its value to the string that you want copied
  el.setAttribute('readonly', ''); // Make it readonly to be tamper-proof
  el.style.position = 'absolute';
  el.style.left = '-9999px'; // Move outside the screen to make it invisible
  document.body.appendChild(el); // Append the <textarea> element to the HTML document
  const selected =
    document.getSelection().rangeCount > 0 // Check if there is any content selected previously
      ? document.getSelection().getRangeAt(0) // Store selection if found
      : false; // Mark as false to know no selection existed before
  el.select(); // Select the <textarea> content
  document.execCommand('copy'); // Copy - only works as a result of a user action (e.g. click events)
  document.body.removeChild(el); // Remove the <textarea> element
  if (selected) { // If a selection existed before copying
    document.getSelection().removeAllRanges(); // Unselect everything on the HTML document
    document.getSelection().addRange(selected); // Restore the original selection
  }
};

function getUrlParameter (url, paramName) {
  // Create a new URL object
  const parsedUrl = new URL(url);

  // Check if the parameter is in the main query string
  let params = new URLSearchParams(parsedUrl.search);
  let paramValue = params.get(paramName);

  // If not found in query string, check the hash (fragment) part
  if (!paramValue) {
    const hash = parsedUrl.hash;
    if (hash.includes('?')) {
      // Extract the part after the '?' in the hash and parse it as query parameters
      params = new URLSearchParams(hash.split('?')[1]);
      paramValue = params.get(paramName);
    }
  }

  return paramValue;
}

;// CONCATENATED MODULE: ./shared/loading.js
const template = () => `
<div class="cf7pa-loading-mask">
<div class="cf7pa-loading-center" role="status">
    <svg class="cf7pa-loading-loader" viewBox="0 0 100 101" fill="none" xmlns="http://www.w3.org/2000/svg">
        <path d="M100 50.5908C100 78.2051 77.6142 100.591 50 100.591C22.3858 100.591 0 78.2051 0 50.5908C0 22.9766 22.3858 0.59082 50 0.59082C77.6142 0.59082 100 22.9766 100 50.5908ZM9.08144 50.5908C9.08144 73.1895 27.4013 91.5094 50 91.5094C72.5987 91.5094 90.9186 73.1895 90.9186 50.5908C90.9186 27.9921 72.5987 9.67226 50 9.67226C27.4013 9.67226 9.08144 27.9921 9.08144 50.5908Z" fill="currentColor"/>
        <path d="M93.9676 39.0409C96.393 38.4038 97.8624 35.9116 97.0079 33.5539C95.2932 28.8227 92.871 24.3692 89.8167 20.348C85.8452 15.1192 80.8826 10.7238 75.2124 7.41289C69.5422 4.10194 63.2754 1.94025 56.7698 1.05124C51.7666 0.367541 46.6976 0.446843 41.7345 1.27873C39.2613 1.69328 37.813 4.19778 38.4501 6.62326C39.0873 9.04874 41.5694 10.4717 44.0505 10.1071C47.8511 9.54855 51.7191 9.52689 55.5402 10.0491C60.8642 10.7766 65.9928 12.5457 70.6331 15.2552C75.2735 17.9648 79.3347 21.5619 82.5849 25.841C84.9175 28.9121 86.7997 32.2913 88.1811 35.8758C89.083 38.2158 91.5421 39.6781 93.9676 39.0409Z" fill="currentFill"/>
    </svg>
    <span class="sr-only">Loading...</span>
</div>
</div>
`;

function Loading () {
  this._id = 'cf7pa-loading';
}

Loading.prototype.show = function () {
  const container = document.createElement('div');
  container.id = this._id;
  container.innerHTML = template();
  document.body.appendChild(container);
};

Loading.prototype.hide = function () {
  const container = document.getElementById(this._id);
  document.body.removeChild(container);
};

/* harmony default export */ const loading = (new Loading());

;// CONCATENATED MODULE: ./shared/fetch.js


const DEFAULT_HEADERS = {
  Accept: 'application/json'
};

const DEFAULT_OPTIONS = {};

/**
 * Checks the status of a response, throwing the Response as an error if
 * it is outside the 200 range.
 *
 * @param {Response} response
 * @return {Response} The response if the status is in the 200 range.
 */
const checkStatus = (response) => {
  if (response.status >= 200 && response.status < 300) {
    return response;
  }

  throw response;
};

const parseJsonResponse = (response) => {
  return Promise.resolve(response.json ? response.json() : Promise.reject(response));
};

const defaultErrorHandler = (response) => {
  return parseJsonResponse(response).then((error) => {
    const unknownError = {
      code: 'unknown_error',
      message: 'An unknown error occurred.'
    };

    throw error || unknownError;
  });
};

const defaultFetchHandler = (nextOptions) => {
  const { url, path, data, parse = true, showLoading = false, ...remainingOptions } = nextOptions;
  let { body, headers } = nextOptions;

  headers = {
    ...DEFAULT_HEADERS,
    ...headers,
    'X-WP-Nonce': cf7paSettings.nonce
  };

  // The `data` property is a shorthand for sending a JSON body.
  if (data) {
    body = JSON.stringify(data);
    headers['Content-Type'] = 'application/json';
  }

  // const

  const responsePromise = window.fetch(
    // Fall back to explicitly passing `window.location` which is the behavior if `undefined` is passed.
    url || path || window.location.href,
    {
      ...DEFAULT_OPTIONS,
      ...remainingOptions,
      body,
      headers
    }
  );

  showLoading && loading.show();

  return responsePromise.then(
    (value) =>
      Promise.resolve(value)
        .then(checkStatus)
        .catch(defaultErrorHandler)
        .then(parseJsonResponse)
        .finally(() => {
          showLoading && loading.hide();
        })
    , (err) => {
      // Re-throw AbortError for the users to handle it themselves.
      if (err && err.name === 'AbortError') {
        throw err;
      }

      // Otherwise, there is most likely no network connection.
      // Unfortunately the message might depend on the browser.
      throw {
        code: 'fetch_error',
        message: 'You are probably offline.'
      };
    }
  );
};

/* harmony default export */ const fetch = (defaultFetchHandler);

;// CONCATENATED MODULE: ./frontend/api/stripe.js
// import apiFetch from '@wordpress/api-fetch';


function retrieveCheckoutSession (data) {
  return fetch({
    path: window.cf7paSettings.root + 'stripe/checkout-form/retrieve_checkout_session',
    method: 'POST',
    data
  });
}

function submitCheckoutForm (data) {
  return fetch({
    path: window.cf7paSettings.root + `stripe/checkout-form/${data.contactFormId}/submit`,
    method: 'POST',
    body: data.formData
  });
}

;// CONCATENATED MODULE: ./frontend/cf7-form/event.js
const triggerEvent = (target, name, detail) => {
  const event = new CustomEvent(`wpcf7${name}`, {
    bubbles: true,
    detail
  });

  if (typeof target === 'string') {
    target = document.querySelector(target);
  }

  target.dispatchEvent(event);
};

;// CONCATENATED MODULE: ./frontend/cf7-form/status.js


const status_setStatus = (form, status) => {
  const defaultStatuses = new Map([
    // 0: Status in API response, 1: Status in HTML class
    ['init', 'init'],
    ['validation_failed', 'invalid'],
    ['acceptance_missing', 'unaccepted'],
    ['spam', 'spam'],
    ['aborted', 'aborted'],
    ['mail_sent', 'sent'],
    ['mail_failed', 'failed'],
    ['submitting', 'submitting'],
    ['resetting', 'resetting'],
    ['validating', 'validating'],
    ['payment_required', 'payment-required']
  ]);

  if (defaultStatuses.has(status)) {
    status = defaultStatuses.get(status);
  }

  if (!Array.from(defaultStatuses.values()).includes(status)) {
    status = status.replace(/[^0-9a-z]+/i, ' ').trim();
    status = status.replace(/\s+/, '-');
    status = `custom-${status}`;
  }

  const prevStatus = form.getAttribute('data-status');

  form.wpcf7.status = status;
  form.setAttribute('data-status', status);
  form.classList.add(status);

  if (prevStatus && prevStatus !== status) {
    form.classList.remove(prevStatus);

    const detail = {
      contactFormId: form.wpcf7.id,
      pluginVersion: form.wpcf7.pluginVersion,
      contactFormLocale: form.wpcf7.locale,
      unitTag: form.wpcf7.unitTag,
      containerPostId: form.wpcf7.containerPost,
      status: form.wpcf7.status,
      prevStatus
    };

    triggerEvent(form, 'statuschanged', detail);
  }

  return status;
};

;// CONCATENATED MODULE: ./frontend/cf7-form/validate.js


function validate (form, options = {}) {
  const {
    target,
    scope = form
  } = options;

  if (undefined === form.wpcf7?.schema) {
    return;
  }

  const schema = { ...form.wpcf7.schema };

  if (undefined !== target) {
    if (!form.contains(target)) {
      return;
    }

    // Event target is not a wpcf7 form control.
    if (!target.closest('.wpcf7-form-control-wrap[data-name]')) {
      return;
    }

    if (target.closest('.novalidate')) {
      return;
    }
  }

  const wrapList = scope.querySelectorAll('.wpcf7-form-control-wrap');

  const formData = Array.from(wrapList).reduce((formData, wrap) => {
    if (wrap.closest('.novalidate')) {
      return formData;
    }

    wrap.querySelectorAll(
      ':where( input, textarea, select ):enabled'
    ).forEach(control => {
      if (!control.name) {
        return;
      }

      switch (control.type) {
        case 'button':
        case 'image':
        case 'reset':
        case 'submit':
          break;
        case 'checkbox':
        case 'radio':
          if (control.checked) {
            formData.append(control.name, control.value);
          }
          break;
        case 'select-multiple':
          for (const option of control.selectedOptions) {
            formData.append(control.name, option.value);
          }
          break;
        case 'file':
          for (const file of control.files) {
            formData.append(control.name, file);
          }
          break;
        default:
          formData.append(control.name, control.value);
      }
    });

    return formData;
  }, new FormData());

  const prevStatus = form.getAttribute('data-status');

  Promise.resolve(setStatus(form, 'validating'))
    .then(status => {
      if (undefined !== swv) {
        const result = swv.validate(schema, formData, options);

        for (const wrap of wrapList) {
          if (undefined === wrap.dataset.name) {
            continue;
          }

          const field = wrap.dataset.name;

          if (result.has(field)) {
            const { error, validInputs } = result.get(field);

            removeValidationError(form, field);

            if (undefined !== error) {
              setValidationError(form, field, error, { scope });
            }

            updateReflection(form, field, validInputs ?? []);
          }

          if (wrap.contains(target)) {
            break;
          }
        }
      }
    })
    .finally(() => {
      setStatus(form, prevStatus);
    });
}

const setValidationError = (form, fieldName, message, options) => {
  const {
    scope = form
  } = options ?? {};

  const errorId = `${form.wpcf7?.unitTag}-ve-${fieldName}`
    .replaceAll(/[^0-9a-z_-]+/ig, '');

  const firstFoundControl = form.querySelector(
		`.wpcf7-form-control-wrap[data-name="${fieldName}"] .wpcf7-form-control`
  );

  const setScreenReaderValidationError = () => {
    const li = document.createElement('li');

    li.setAttribute('id', errorId);

    if (firstFoundControl && firstFoundControl.id) {
      li.insertAdjacentHTML(
        'beforeend',
				`<a href="#${firstFoundControl.id}">${message}</a>`
      );
    } else {
      li.insertAdjacentText(
        'beforeend',
        message
      );
    }

    form.wpcf7.parent.querySelector(
      '.screen-reader-response ul'
    ).appendChild(li);
  };

  const setVisualValidationError = () => {
    scope.querySelectorAll(
			`.wpcf7-form-control-wrap[data-name="${fieldName}"]`
    ).forEach(wrap => {
      const tip = document.createElement('span');
      tip.classList.add('wpcf7-not-valid-tip');
      tip.setAttribute('aria-hidden', 'true');
      tip.insertAdjacentText('beforeend', message);
      wrap.appendChild(tip);

      wrap.querySelectorAll('[aria-invalid]').forEach(elm => {
        elm.setAttribute('aria-invalid', 'true');
      });

      wrap.querySelectorAll('.wpcf7-form-control').forEach(control => {
        control.classList.add('wpcf7-not-valid');
        control.setAttribute('aria-describedby', errorId);

        if (typeof control.setCustomValidity === 'function') {
          control.setCustomValidity(message);
        }

        if (control.closest('.use-floating-validation-tip')) {
          control.addEventListener('focus', event => {
            tip.setAttribute('style', 'display: none');
          });

          tip.addEventListener('click', event => {
            tip.setAttribute('style', 'display: none');
          });
        }
      });
    });
  };

  setScreenReaderValidationError();
  setVisualValidationError();
};

const removeValidationError = (form, fieldName) => {
  const errorId = `${form.wpcf7?.unitTag}-ve-${fieldName}`
    .replaceAll(/[^0-9a-z_-]+/ig, '');

  form.wpcf7.parent.querySelector(
		`.screen-reader-response ul li#${errorId}`
  )?.remove();

  form.querySelectorAll(
		`.wpcf7-form-control-wrap[data-name="${fieldName}"]`
  ).forEach(wrap => {
    wrap.querySelector('.wpcf7-not-valid-tip')?.remove();

    wrap.querySelectorAll('[aria-invalid]').forEach(elm => {
      elm.setAttribute('aria-invalid', 'false');
    });

    wrap.querySelectorAll('.wpcf7-form-control').forEach(control => {
      control.removeAttribute('aria-describedby');
      control.classList.remove('wpcf7-not-valid');

      if (typeof control.setCustomValidity === 'function') {
        control.setCustomValidity('');
      }
    });
  });
};

const updateReflection = (form, field, validInputs) => {
  form.querySelectorAll(
		`[data-reflection-of="${field}"]`
  ).forEach(reflection => {
    if (reflection.tagName.toLowerCase() === 'output') {
      const output = reflection;

      if (validInputs.length === 0) {
        validInputs.push(output.dataset.default);
      }

      validInputs.slice(0, 1).forEach(input => {
        if (input instanceof File) {
          input = input.name;
        }

        output.textContent = input;
      });
    } else {
      reflection.querySelectorAll(
        'output'
      ).forEach(output => {
        if (output.hasAttribute('data-default')) {
          if (validInputs.length === 0) {
            output.removeAttribute('hidden');
          } else {
            output.setAttribute('hidden', 'hidden');
          }
        } else {
          output.remove();
        }
      });

      validInputs.forEach(input => {
        if (input instanceof File) {
          input = input.name;
        }

        const output = document.createElement('output');

        output.setAttribute('name', field);
        output.textContent = input;

        reflection.appendChild(output);
      });
    }
  });
};

;// CONCATENATED MODULE: ./frontend/form-base.js





class FormBase {
  static initForms () {
    const FormClass = this;
    document.querySelectorAll(
      '.wpcf7 > form'
    ).forEach(form => {
      if (!form.querySelector(`input[name="${FormClass.form_type}"]`)) return;

      if (FormClass.enable && !FormClass.enable(form)) return;

      // eslint-disable-next-line no-new
      new FormClass(form);
    });
  }

  constructor (formElement) {
    this.form = formElement;
    this.initStripe();
    this.renderPaymentForm();
    this.bindEvents();
  }

  initStripe () {
    if (typeof Stripe !== 'undefined') {
      this.stripe = window.Stripe(window.cf7paSettings.apiKey);
    } else {
      this.showError('Stripe JS is not loaded');
    }
  }

  renderPaymentForm () {}

  bindEvents () {}

  collectSubmitFormData () {
    const form = this.form;
    const formData = new FormData(form);
    formData.append('_cf7pa_submission', this.constructor.form_submission_name);

    const detail = {
      contactFormId: form.wpcf7.id,
      pluginVersion: form.wpcf7.pluginVersion,
      contactFormLocale: form.wpcf7.locale,
      unitTag: form.wpcf7.unitTag,
      containerPostId: form.wpcf7.containerPost,
      status: form.wpcf7.status,
      inputs: Array.from(
        formData,
        val => {
          const name = val[0]; const value = val[1];
          return name.match(/^_/) ? false : { name, value };
        }
      ).filter(val => val !== false),
      formData
    };
    return detail;
  }

  async submitForm (event) {
    const form = this.form;
    event.preventDefault();
    event.stopPropagation();

    this.clearResponse();
    const detail = this.collectSubmitFormData();

    status_setStatus(form, 'submitting');

    return submitCheckoutForm(detail).then(response => {
      if (response.status !== 'stripe-checkout-success') {
        const status = status_setStatus(form, response.status);

        detail.status = response.status;
        detail.apiResponse = response;

        if (['invalid', 'unaccepted', 'spam', 'aborted'].includes(status)) {
          triggerEvent(form, status, detail);
        } else if (['sent', 'failed'].includes(status)) {
          triggerEvent(form, `mail${status}`, detail);
        }
      }

      return response;
    }).then(response => {
      if (response.invalid_fields) {
        response.invalid_fields.forEach(error => {
          setValidationError(this.form, error.field, error.message);
        });
      }

      if (['custom-stripe-invalid', 'invalid', 'unaccepted', 'spam', 'aborted'].includes(this.form.wpcf7.status)) {
        this.showError(response.message);
      }

      return response;
    }).catch(ex => {
      this.showError(ex.message);
      return ex;
    });
  }

  submitContactForm7 () {
    window.wpcf7.submit(this.form);
  }

  getFieldElemment () {
    return this.form.querySelector(this.getSelectors().fieldElement);
  }

  getFieldName () {
    const options = this.getFieldOptions();
    return options.name;
  }

  getFieldOptions () {
    const fieldInput = this.form.querySelector(this.getSelectors().fieldInputElement);
    return fieldInput.dataset;
  }

  setFieldValue (value) {
    this.setFormFieldValue(this.getSelectors().fieldInputElement, value);
  }

  setFormFieldValue (selector, value) {
    const fieldInput = this.form.querySelector(selector);
    if (fieldInput) {
      fieldInput.value = value;
    }
  }

  clearFormFieldError () {
    jQuery('.cf7pa-not-valid-tip').remove();
  }

  setFormFieldError (message) {
    const tip = document.createElement('span');
    tip.classList.add('wpcf7-not-valid-tip');
    tip.classList.add('cf7pa-not-valid-tip');
    tip.setAttribute('aria-hidden', 'true');
    tip.insertAdjacentText('beforeend', message);
    jQuery(tip).insertAfter('.cf7pa-text-field-textual');
  }

  displayFormMessage (message, autoScroll = false) {
    this.form.wpcf7.parent.querySelector(
      '.screen-reader-response [role="status"]'
    ).insertAdjacentText('beforeend', message);

    this.form.querySelectorAll('.wpcf7-response-output').forEach(div => {
      div.innerText = message;
    });

    if (autoScroll) {
      const responseOutput = this.form.querySelector('.wpcf7-response-output');
      responseOutput.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
  }

  showSuccess (message) {
    status_setStatus(this.form, 'mail_sent');
    this.displayFormMessage(message, true);
  }

  showError (message) {
    status_setStatus(this.form, 'mail_failed');
    this.displayFormMessage(message, true);
  }

  clearResponse () {
    const form = this.form;
    form.querySelectorAll('.wpcf7-form-control-wrap').forEach(wrap => {
      if (wrap.dataset.name) {
        removeValidationError(form, wrap.dataset.name);
      }
    });

    form.wpcf7.parent.querySelector(
      '.screen-reader-response [role="status"]'
    ).innerText = '';

    form.querySelectorAll('.wpcf7-response-output').forEach(div => {
      div.innerText = '';
    });
  };
}

/* harmony default export */ const form_base = (FormBase);

;// CONCATENATED MODULE: ./frontend/form-redirection.js





class CF7PAFormRedirection extends form_base {
  static form_type = '_cf7pa_form_redirect';
  static form_submission_name = 'Form_Redirection_Submission';

  renderPaymentForm () {
    this.checkStatus();
  }

  bindEvents () {
    this.form.addEventListener('submit', this.handleSubmitForm.bind(this), true);
  }

  handleSubmitForm (event) {
    this.submitForm(event).then(response => {
      if (response.redirectUrl) {
        window.location.href = response.redirectUrl;
      }
    });
    return false;
  }

  async checkStatus () {
    const sessionId = getUrlParameter(window.location.href, 'session_id');
    if (!sessionId) {
      return;
    }

    status_setStatus(this.form, 'submitting');
    const { status, messages, form_id: formId } = await retrieveCheckoutSession({ session_id: sessionId });
    if (formId !== this.form.wpcf7.id) return;
    switch (status) {
      case 'paid':
      case 'succeeded':
        this.showSuccess(messages.mail_sent_ok || 'Payment succeeded!');
        break;
      case 'processing':
        this.showSuccess('Your payment is processing.');

        this.checkStatus();
        break;
      case 'unpaid':
      case 'requires_payment_method':
        this.showError('Your payment was not successful, please try again.');
        break;
      default:
        this.showError('Something went wrong.');
        break;
    }
  }
}

/* harmony default export */ const form_redirection = (CF7PAFormRedirection);

;// CONCATENATED MODULE: ./frontend/free.js



(function ($) {
  $(document).ready(function () {
    form_redirection.initForms();
  });
})(jQuery);

/******/ })()
;