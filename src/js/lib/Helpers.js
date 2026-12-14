/* global crypto, fetch, performance, requestAnimationFrame, window, Element, HTMLDocument */

/**
 * Tests two Objects / arrays equality
 * @param  {Object | Array} a [description]
 * @param  {Object | Array} other [description]
 * @return {Boolean}
 */
export const areObjectsEqual = (a, b) => {
  const type = Object.prototype.toString.call(a);

  if (type !== Object.prototype.toString.call(b)) {
    return false;
  }

  if (["[object Array]", "[object Object]"].indexOf(type) < 0) {
    return false;
  }

  const aLen = type === "[object Array]" ? a.length : Object.keys(a).length;
  const bLen = type === "[object Array]" ? b.length : Object.keys(b).length;
  if (aLen !== bLen) {
    return false;
  }

  const compare = function (item1, item2) {
    const itemType = Object.prototype.toString.call(item1);

    // If an object or array, compare recursively
    if (["[object Array]", "[object Object]"].indexOf(itemType) >= 0) {
      if (!areObjectsEqual(item1, item2)) {
        return false;
      }
    } else {
      if (itemType !== Object.prototype.toString.call(item2)) {
        return false;
      }
      if (itemType === "[object Function]") {
        if (item1.toString() !== item2.toString()) {
          return false;
        }
      } else {
        if (item1 !== item2) {
          return false;
        }
      }
    }
  };

  // Compare properties
  if (type === "[object Array]") {
    for (var i = 0; i < aLen; i++) {
      if (compare(a[i], b[i]) === false) {
        return false;
      }
    }
  } else {
    for (var key in a) {
      if (a.hasOwnProperty(key)) {
        if (compare(a[key], b[key]) === false) {
          return false;
        }
      }
    }
  }

  return true;
};

/**
 * Returns url basename
 * @param  {string} url
 * @return {string}
 */
export const basename = (url) => {
  return url.split(/[\\/]/).pop();
};

/**
 * Returns the base url for a specified url part
 * @param  {string} segment
 * @return {string}
 */
export const baseUrl = (segment = "") => {
  const pathArray = window.location.pathname.split("/");
  const indexOfSegment = !segment ? -1 : pathArray.indexOf(segment);
  // make base_url be the origin plus the path to the segment
  return window.location.origin + pathArray.slice(0, indexOfSegment).join("/");
};

/**
 * Interface to fetch api
 * methods:
 *   newRequest -> takes a url with data, credentials and headers and executes request
 */
export class Fetch {
  newRequest(
    url,
    request,
    credentials = "same-origin",
    headers = {
      Accept: "application/json",
      "Content-Type": "application/json",
    },
  ) {
    function toError(response, payload) {
      const message =
        (payload && payload.message) ||
        response.statusText ||
        "Request failed";
      // Keep the HTTP status in the message so callers can surface context
      // even when the server responds with an empty body (e.g. a bare 401).
      const error = new Error(`HTTP ${response.status}: ${message}`);
      error.status = response.status;
      error.code = payload && payload.code !== undefined
        ? payload.code
        : response.status;
      error.data = payload ? payload.data : null;
      return error;
    }

    function processResponse(response) {
      // Read as text first: error responses may be empty or non-JSON, and a
      // failed response.json() used to leave the promise pending forever.
      return response.text().then((body) => {
        let payload = {};
        if (body) {
          try {
            payload = JSON.parse(body);
          } catch {
            payload = { message: body.slice(0, 200) };
          }
        }
        if (!response.ok) {
          return Promise.reject(toError(response, payload));
        }
        return {
          status: response.status,
          code: payload.code,
          data: payload.data,
          message: payload.message,
        };
      });
    }

    // Merge defaults with any caller headers, and let the browser set the
    // multipart Content-Type (including its boundary) for FormData bodies.
    const requestHeaders = { ...headers };
    if (typeof FormData !== "undefined" && request instanceof FormData) {
      delete requestHeaders["Content-Type"];
    }

    return fetch(url, {
      method: "POST",
      body: request,
      credentials: credentials,
      headers: requestHeaders,
    }).then(processResponse);
  }
}

/**
 * Converts html string to dom node
 * @param  {string} html HTML string to be processed
 * @return {DOMNode}      valid DOMNode
 */
export const htmlToElement = (html) => {
  const template = document.createElement("template");

  // removing extra white spaces
  html = html.trim();
  template.innerHTML = html;
  return template.content.firstChild;
};

/**
 * Tests if input is a DOMNode
 * @param  {any} input input
 * @return {Boolean}
 */
export const isDomNode = (input) => {
  return input instanceof Element || input instanceof HTMLDocument;
};

/**
 * Tests if input is function
 * @param  {any} input
 * @return {Boolean}
 */
export const isFunction = (input) => {
  return input instanceof Function;
};

export const isHexColor = (input) => {
  const regex = new RegExp(/^#([A-Fa-f0-9]{3,4}|[A-Fa-f0-9]{6}|[A-Fa-f0-9]{8})$/);
  return regex.test(input);
};

/**
 * Provides preventDefault shorthand
 * @param  {event} event
 * @return {[type]}       [description]
 */
export const preventDefaults = (event) => {
  if (event && event.target) {
    event.preventDefault();
    event.stopPropagation();
  }
};

/**
 * Removes HTML content from string
 * @param  {String} str input
 * @return {String}     output
 */
export const removeHtml = (str) => {
  const tmp = document.createElement("div");
  tmp.innerHTML = str;
  return tmp.textContent || tmp.innerText;
};

/**
 * Replace content editable entities by better ones
 * @param  {string} str [description]
 * @return {string}     [description]
 */
export const processContentEditable = (str) => {
  let processed = str.trim();
  processed = processed.replace(/(<div><br>)*<\/div>/g, "<br/>");
  processed = processed.replace(/<div>/g, "");

  return processed;
};

/**
 * Removes extension from filename
 * @param  {String} str input
 * @return {String}     output
 */
export const stripExtension = (str) => {
  return str.replace(/\.[^/.]+$/, "");
};

/**
 * Merges an option object values with a default one if key exists in default
 * @param  {Object} options
 * @return {Object}
 */
export const mergeSettings = (options, defaults = {}) => {
  if (!options) {
    return defaults;
  }
  for (const attrName in options) {
    defaults[attrName] = options[attrName];
  }

  return defaults;
};

/**
 * Returns a UUIDv4 string
 * @return {String}
 */
export const uuidv4 = () => {
  return ([1e7] + -1e3 + -4e3 + -8e3 + -1e11).replace(/[018]/g, (c) =>
    (
      c ^
      (crypto.getRandomValues(new Uint8Array(1))[0] & (15 >> (c / 4)))
    ).toString(16),
  );
};
