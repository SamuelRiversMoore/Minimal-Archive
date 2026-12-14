/* global Event */

import LazyLoad from "./LazyLoad.js";
import Image from "./Image.js";
import {
  EVENT_IMAGE_UPDATE,
  EVENT_NEXT_IMAGE,
  EVENT_RESET,
} from "./Constants.js";
import {
  basename,
  htmlToElement,
  isDomNode,
  mergeSettings,
  removeHtml,
  stripExtension,
} from "./Helpers.js";

class Gallery {
  /**
   * @param {Object}  options
   * @param {string}  options.gallerySelector
   * @param {string}  options.imageSelector
   * @param {string}  options.lazyloadSelector
   * @param {boolean} options.active
   */
  constructor(options) {
    const defaults = {
      gallerySelector: ".Gallery",
      imageSelector: ".Image",
      lazyloadSelector: ".lazy",
      active: true,
    };
    const { gallerySelector, imageSelector, lazyloadSelector, active } =
      mergeSettings(options, defaults);

    // Bind callbacks once — keeps listener identity stable for add/removeEventListener
    this.keyHandler = this.keyHandler.bind(this);
    this.updateImage = this.updateImage.bind(this);
    this.next = this.next.bind(this);
    this.prev = this.prev.bind(this);
    this._preloadFromEvent = this._preloadFromEvent.bind(this);

    this._active = false;
    this._current = null;
    this._imageSelector = imageSelector;
    this._gallery = document.querySelector(gallerySelector);
    if (!this._gallery) {
      console.warn(
        `[Gallery] No DOM node found for selector "${gallerySelector}". Adding images may fail.`,
      );
    }

    this._images = this._initializeImages(imageSelector, active);
    this._lazyload = new LazyLoad({ elements_selector: lazyloadSelector });

    const initialSortOrder =
      options?.sortOrder ?? this._gallery?.dataset?.sortOrder ?? null;
    this.sortImages(initialSortOrder);
    this._imagesBackup = [...this._images];

    this[active ? "activate" : "deactivate"](true);
  }

  // ---------------------------------------------------------------------------
  // Activation lifecycle
  // ---------------------------------------------------------------------------

  activate(force = false) {
    if (!force && this._active) return;
    this._active = true;
    this._updateGalleryClasses();
    this._initActiveListeners();
  }

  deactivate(force = false) {
    if (!force && !this._active) return;
    this._active = false;
    this._updateGalleryClasses();
    this._removeActiveListeners();
    this._deactivateImages();
  }

  toggleActive() {
    this[!this._active ? "activate" : "deactivate"](true);
  }

  _updateGalleryClasses() {
    this._gallery?.classList.toggle("Gallery--active", this._active);
    this._gallery?.classList.toggle("Gallery--inactive", !this._active);
  }

  // ---------------------------------------------------------------------------
  // Listener setup / teardown
  // ---------------------------------------------------------------------------

  _initActiveListeners() {
    document.addEventListener(EVENT_IMAGE_UPDATE, this.updateImage);
    document.addEventListener(EVENT_NEXT_IMAGE, this.next);
    document.addEventListener("keyup", this.keyHandler);
    this._gallery?.addEventListener("mouseover", this._preloadFromEvent);
    this._gallery?.addEventListener("touchstart", this._preloadFromEvent, {
      passive: true,
    });
    this._activateImages();
  }

  _removeActiveListeners() {
    document.removeEventListener(EVENT_IMAGE_UPDATE, this.updateImage);
    document.removeEventListener(EVENT_NEXT_IMAGE, this.next);
    document.removeEventListener("keyup", this.keyHandler);
    this._gallery?.removeEventListener("mouseover", this._preloadFromEvent);
    this._gallery?.removeEventListener("touchstart", this._preloadFromEvent);
    this._deactivateImages();
  }

  _activateImages() {
    this._images.forEach((image) => image.activate());
  }

  _deactivateImages() {
    this._images.forEach((image) => image.deactivate());
  }

  // ---------------------------------------------------------------------------
  // Image management
  // ---------------------------------------------------------------------------

  /**
   * Sorts current images in place and reorders DOM.
   * @param {string} sortOrder "asc" | "desc" | "custom"
   */
  sortImages(sortOrder = "asc") {
    if (sortOrder !== "asc" && sortOrder !== "desc") return;
    const collator = new Intl.Collator("en", {
      numeric: true,
      sensitivity: "base",
    });
    this._images.sort((a, b) => {
      const cmp = collator.compare(a.filename ?? "", b.filename ?? "");
      return sortOrder === "desc" ? -cmp : cmp;
    });
    this._images.forEach((image) => this._gallery?.appendChild(image.dom));
  }

  /**
   * Replaces the gallery contents from a plain data array.
   * @param {Array<{filename: string, src?: string, _dom?: Element}>} images
   * @param {string} sortOrder "asc" | "desc" | "custom"
   */
  setImages(images, sortOrder = "asc") {
    if (!images?.length) {
      this._removeActiveListeners();
      this._images = [];
      this._current = null;
      this._gallery?.replaceChildren();
      return;
    }

    const snapshots = images.map((image) => {
      const img = image.dom?.querySelector("img");
      return {
        filename: image.filename,
        src:
          img?.getAttribute("data-src") ??
          image.thumb ??
          image.src ??
          image.url ??
          null,
        full:
          img?.getAttribute("data-full") ?? (image.dom ? null : image.src) ?? null,
      };
    });

    this._removeActiveListeners();
    this._images = [];
    this._current = null;
    this._gallery?.replaceChildren();

    const collator = new Intl.Collator("en", {
      numeric: true,
      sensitivity: "base",
    });

    if (sortOrder === "asc" || sortOrder === "desc") {
      snapshots.sort((a, b) => {
        const cmp = collator.compare(a.filename ?? "", b.filename ?? "");
        return sortOrder === "desc" ? -cmp : cmp;
      });
    }

    snapshots.forEach(({ src, filename, full }) => {
      if (src && filename) {
        this.addImage(this._buildImageDom(src, filename, full));
      }
    });

    if (this._active) this._initActiveListeners();
  }

  addImage(dom) {
    const image = this._buildImage(dom, this._active);
    if (!image) return null;

    if (!document.body.contains(dom) && this._gallery) {
      const existing = this._gallery.querySelectorAll(this._imageSelector);
      existing.length
        ? existing[existing.length - 1].after(dom)
        : this._gallery.appendChild(dom);
    }

    this._images.push(image);
    this._imagesBackup = [...this._images];
    this._lazyload.update();
    return image;
  }

  removeImageById(id) {
    const target = this._images.find((img) => img.id === id);
    if (target) {
      target.dom.classList.add("Image--markedfordeletion");
      this._images = this._images.filter((img) => img.id !== id);
    }
    return this._images;
  }

  revertRemoveImageById(id) {
    if (this._images.some((img) => img.id === id)) return this._images;

    const match = this._imagesBackup.find((img) => img.id === id);
    if (match) {
      match.dom.classList.remove("Image--markedfordeletion");
      const backupIndex = this._imagesBackup.findIndex((img) => img.id === id);
      let insertAt = this._images.length;
      for (let i = backupIndex + 1; i < this._imagesBackup.length; i++) {
        const idx = this._images.findIndex(
          (img) => img.id === this._imagesBackup[i].id,
        );
        if (idx !== -1) {
          insertAt = idx;
          break;
        }
      }
      this._images.splice(insertAt, 0, match);
      this._images.forEach((img) => this._gallery?.appendChild(img.dom));
    }
    return this._images;
  }

  // ---------------------------------------------------------------------------
  // Current image / navigation
  // ---------------------------------------------------------------------------

  updateImage(e) {
    const newImage = e?.detail?.image instanceof Image ? e.detail.image : null;
    if (newImage && newImage !== this._current) {
      this._setCurrentImage(newImage);
    }
  }

  _setCurrentImage(image) {
    if (this._current instanceof Image && this._current !== image) {
      this._current.status = false;
    }
    this._current = image;
    if (this._current instanceof Image) {
      if (this._current.status !== true) {
        this._current.status = true;
      }
      this._preloadNeighbors(this._current);
      this._current.dom.scrollIntoView({
        block: "center",
        inline: "center",
      });
    } else {
      window.scrollTo({ top: 0 });
    }
  }

  /**
   * Loads a full-size image in the background so it is ready before it is shown.
   */
  _preloadImage(image) {
    const img = image?.dom?.querySelector("img");
    const full = img?.getAttribute("data-full");
    if (!full) return;

    this._preloaded ??= new Set();
    if (this._preloaded.has(full)) return;
    this._preloaded.add(full);

    const preload = new window.Image();
    preload.decoding = "async";
    this._preloaders ??= [];
    this._preloaders.push(preload);
    preload.onload = preload.onerror = () => {
      this._preloaders = this._preloaders.filter((item) => item !== preload);
    };
    preload.src = full;
  }

  /**
   * Preloads the enlarged image and its neighbours for smooth navigation.
   */
  _preloadNeighbors(image) {
    const index = this._images.indexOf(image);
    if (index === -1) return;

    const count = this._images.length;
    this._preloadImage(image);
    if (count > 1) this._preloadImage(this._images[(index + 1) % count]);
    if (count > 2) {
      this._preloadImage(this._images[(index - 1 + count) % count]);
    }
  }

  /**
   * Warms the full-size image when the pointer or a touch reaches it.
   */
  _preloadFromEvent(event) {
    const dom = event.target?.closest?.(this._imageSelector);
    if (!dom) return;
    this._preloadImage(this._images.find((image) => image.dom === dom));
  }

  next() {
    if (!this._images.length) return;
    const index = this._images.indexOf(this._current);
    const nextIndex = index === -1 ? 0 : (index + 1) % this._images.length;
    this._setCurrentImage(this._images[nextIndex]);
  }

  prev() {
    if (!this._images.length) return;
    const index = this._images.indexOf(this._current);
    const prevIndex =
      index === -1
        ? this._images.length - 1
        : (index - 1 + this._images.length) % this._images.length;
    this._setCurrentImage(this._images[prevIndex]);
  }

  keyHandler(e) {
    switch (e.key) {
      case "ArrowLeft":
        if (this._current) {
          e.preventDefault();
          this.prev();
        }
        break;
      case "ArrowRight":
        if (this._current) {
          e.preventDefault();
          this.next();
        }
        break;
      case "Escape":
        this.reset();
        break;
    }
  }

  reset() {
    document.dispatchEvent(new Event(EVENT_RESET));
  }

  // ---------------------------------------------------------------------------
  // Teardown
  // ---------------------------------------------------------------------------

  destroy() {
    this.deactivate(true);
    this._lazyload?.destroy();
    this._images = [];
    this._imagesBackup = [];
    this._current = null;
    this._gallery = null;
  }

  // ---------------------------------------------------------------------------
  // Accessors
  // ---------------------------------------------------------------------------

  set current(image) {
    this._setCurrentImage(image);
  }
  get current() {
    return this._current;
  }

  get images() {
    return this._images;
  }
  set images(images) {
    this._images = images;
  }

  get dom() {
    return this._gallery;
  }

  // ---------------------------------------------------------------------------
  // Private: DOM builders
  // ---------------------------------------------------------------------------

  _initializeImages(selector, active) {
    return [...document.querySelectorAll(selector)]
      .map((node) => this._buildImage(node, active))
      .filter(Boolean);
  }

  _buildImage(dom, active) {
    if (!dom || !isDomNode(dom)) return null;

    const imgEl = dom.querySelector("img");
    const filename = imgEl?.getAttribute("data-filename")
      ? basename(imgEl.getAttribute("data-filename"))
      : imgEl
        ? basename(imgEl.src)
        : null;

    const caption =
      dom.querySelector(".Image__caption span")?.innerHTML ?? null;

    return new Image({
      url: imgEl?.src ?? null,
      filename,
      caption,
      dom,
      active,
      editable: !active,
    });
  }

  _buildImageDom(src, filename, full = null) {
    const fullAttr = full ? ` data-full="${removeHtml(full)}"` : "";
    return htmlToElement(`
      <div class="Image">
        <div class="Image__container">
          <img class="lazy miniarch" src="./assets/css/loading.gif" data-src="${src}"${fullAttr} data-filename="${filename}" title="${filename} preview" />
        </div>
        <div class="Image__caption"><span contenteditable="true">${stripExtension(filename)}</span></div>
      </div>
    `);
  }
}

export default Gallery;
