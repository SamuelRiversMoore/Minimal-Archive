/* global CustomEvent, Event */

import {
  EVENT_RESET,
  EVENT_STATUS_CHANGE,
  EVENT_IMAGE_UPDATE,
  EVENT_NEXT_IMAGE,
} from "./Constants.js";

import {
  isDomNode,
  uuidv4,
  htmlToElement,
  mergeSettings,
  removeHtml,
} from "./Helpers.js";

class Image {
  constructor(options) {
    const defaults = {
      dom: null,
      filename: null,
      active: true,
      url: null,
      caption: null,
      imageSelector: ".Image",
      lazyloadSelector: ".lazy",
      editable: false,
    };
    const { url, filename, caption, dom, active, editable } = mergeSettings(
      options,
      defaults,
    );

    this.applyStyle = () => {
      if (this._dom) {
        if (this._status) {
          this._dom.classList.add("Image--active");
          this._dom.classList.remove("Image--inactive");
        } else {
          this._dom.classList.remove("Image--active");
          this._dom.classList.add("Image--inactive");
        }
      }
    };

    this.resetStatus = () => this._setStatus(false);
    this.toggleStatus = () => this._setStatus(!this._status);
    this.handleClick = (event) => {
      // Let users select the caption text instead of advancing the gallery.
      if (event?.target?.closest?.(".Image__caption")) return;
      if (this._status === true) {
        this.nextImage();
      } else {
        this.toggleStatus();
      }
    };
    this.nextImage = () => document.dispatchEvent(new Event(EVENT_NEXT_IMAGE));
    this.updateCaption = () => {
      if (this._captionSelector) {
        this._caption = removeHtml(this._captionSelector.innerHTML);
      }
    };

    this._id = uuidv4();
    this._dom = isDomNode(dom) ? dom : this.generateDom(url, filename, caption);
    if (!this._dom) {
      console.warn("%o is not a dom element. Can't get image dom.", dom);
    }
    this._src = url;
    this._caption = removeHtml(caption);
    this._filename = filename;
    this._captionSelector =
      this._dom && this._dom.querySelector("[contenteditable]");
    this._active = active;
    this._status = false;
    this._editable = editable;
    this._blur = null;
    this._blurToken = 0;

    this.applyStyle();
    if (this._active) {
      this.activate(true);
    }
    if (this._editable && this._captionSelector) {
      this._captionSelector.addEventListener("input", this.updateCaption);
    }
  }

  activate(force) {
    if (force || !this._active) {
      this._active = true;
      this.initListeners();
    }
  }

  deactivate(force) {
    if (force || this._active) {
      this._active = false;
      this.removeListeners();
    }
  }

  initListeners() {
    if (this._dom) {
      this._dom.addEventListener("click", this.handleClick);
    }
    document.addEventListener(EVENT_RESET, this.resetStatus);
  }

  removeListeners() {
    if (this._dom) {
      this._dom.removeEventListener("click", this.handleClick);
    }
    document.removeEventListener(EVENT_RESET, this.resetStatus);
  }

  _setStatus(value) {
    if (this._status === value) return; // Early exit if no change
    this._status = value;
    this._applySourceStatus();
    this.applyStyle();
    if (this._dom) {
      this._dom.dispatchEvent(new Event(EVENT_STATUS_CHANGE));
    }
    document.dispatchEvent(
      new CustomEvent(EVENT_IMAGE_UPDATE, {
        detail: { image: this._status ? this : null },
      }),
    );
  }

  /**
   * Show the full-size image while active, then fall back to the thumbnail.
   */
  _applySourceStatus() {
    const img = this._dom?.querySelector("img");
    if (!img) return;

    if (this._status) {
      const full = img.getAttribute("data-full");
      if (!full) {
        this._hideBlurPlaceholder();
        return;
      }
      if (img.getAttribute("src") !== full) {
        img.removeAttribute("srcset");
        img.removeAttribute("sizes");
        img.src = full;
        this._showBlurPlaceholder(img);
      }
      return;
    }

    this._hideBlurPlaceholder();
    const src = img.getAttribute("data-src");
    const srcset = img.getAttribute("data-srcset");
    const sizes = img.getAttribute("data-sizes");
    if (srcset) img.setAttribute("srcset", srcset);
    else img.removeAttribute("srcset");
    if (sizes) img.setAttribute("sizes", sizes);
    else img.removeAttribute("sizes");
    if (src) img.src = src;
  }

  /**
   * Covers the enlarging image with its blurred thumbnail until the full
   * image has loaded, so there is no low-res flash.
   */
  _showBlurPlaceholder(img) {
    const container = img.parentElement;
    if (!container) return;

    // The full image is already decoded; no placeholder needed.
    if (img.complete && img.naturalWidth > 0) {
      this._hideBlurPlaceholder();
      return;
    }

    const thumb =
      img.getAttribute("data-src") || img.currentSrc || img.getAttribute("src");
    if (!thumb) return;

    let blur = container.querySelector(".Image__blur");
    if (!blur) {
      blur = document.createElement("div");
      blur.className = "Image__blur";
      blur.setAttribute("aria-hidden", "true");
      container.insertBefore(blur, img);
    }
    blur.style.backgroundImage = `url("${thumb}")`;
    blur.classList.remove("Image__blur--hidden");
    this._blur = blur;

    const token = (this._blurToken += 1);
    const reveal = () => {
      if (this._blurToken !== token) return;
      blur.classList.add("Image__blur--hidden");
      this._blur = null;
    };
    img.addEventListener("load", reveal, { once: true });
    img.addEventListener("error", reveal, { once: true });
  }

  _hideBlurPlaceholder() {
    this._blurToken += 1;
    this._blur?.remove();
    this._blur = null;
  }

  generateDom(src, filename, caption) {
    if (!src) return null;

    return htmlToElement(`<div class="Image">
      <div class="Image__container">
        <img class="lazy miniarch" src="./assets/css/loading.gif" data-src="${removeHtml(src)}" data-filename="${removeHtml(filename)}" title="${removeHtml(filename)} preview" />
      </div>
      <div class="Image__caption"><span contenteditable="true">${removeHtml(caption) ?? ""}</span></div>
      </div>`);
  }

  destroy() {
    this.deactivate(true);
    this._hideBlurPlaceholder();
    if (this._captionSelector) {
      this._captionSelector.removeEventListener("input", this.updateCaption);
    }
    this._dom = null;
    this._captionSelector = null;
  }

  get id() {
    return this._id;
  }

  get dom() {
    return this._dom;
  }
  set dom(dom) {
    this._dom = dom;
  }

  get status() {
    return this._status;
  }

  set status(value) {
    this._setStatus(value);
  }

  get caption() {
    return this._caption;
  }
  set caption(caption) {
    this._caption = caption;
  }

  get filename() {
    return this._filename;
  }
  set filename(filename) {
    this._filename = removeHtml(filename);
  }

  get src() {
    return this._src;
  }
  set src(src) {
    this._src = removeHtml(src);
  }
}

export default Image;
