import Editor from './lib/Editor.js'
import Loader from './lib/Loader.js'
import {
  baseUrl,
  isDomNode
} from './lib/Helpers.js'

const getCsrfToken = (domNode) => {
  if (domNode && isDomNode(domNode)) {
    const inputElement = domNode.querySelector('[name=csrf_token]')
    return inputElement && inputElement.value
  }
}

/**
 * Enables mouse/pen drag-to-scroll on a horizontally scrollable element.
 * Touch scrolling is left to the browser for native momentum.
 * @param {Element} scroller
 */
const enableDragScroll = (scroller) => {
  if (!scroller) return

  let pointerId = null
  let startX = 0
  let startScroll = 0
  let moved = false
  let suppressClick = false

  const stop = () => {
    scroller.classList.remove('is-dragging')
    pointerId = null
    moved = false
  }

  scroller.addEventListener('pointerdown', (event) => {
    if (event.pointerType === 'touch') return
    if (event.button !== 0) return
    pointerId = event.pointerId
    startX = event.clientX
    startScroll = scroller.scrollLeft
    moved = false
    suppressClick = false
  })

  scroller.addEventListener('pointermove', (event) => {
    if (pointerId === null || event.pointerId !== pointerId) return
    const delta = event.clientX - startX
    if (!moved && Math.abs(delta) > 4) {
      moved = true
      scroller.classList.add('is-dragging')
      scroller.setPointerCapture?.(pointerId)
    }
    if (!moved) return
    event.preventDefault()
    scroller.scrollLeft = startScroll - delta
  })

  const end = (event) => {
    if (pointerId === null) return
    if (event && event.pointerId !== pointerId) return
    if (moved) {
      // Swallow the click that follows a drag so tools do not activate.
      suppressClick = true
      setTimeout(() => {
        suppressClick = false
      }, 0)
    }
    stop()
  }

  scroller.addEventListener('pointerup', end)
  scroller.addEventListener('pointercancel', end)
  scroller.addEventListener('pointerleave', end)
  scroller.addEventListener('click', (event) => {
    if (suppressClick) {
      event.preventDefault()
      event.stopPropagation()
    }
  }, true)
}

document.addEventListener('DOMContentLoaded', () => {
  ; (() => new Loader())()
  const editor = new Editor({
    bgColor: bg_color.value,
    textColor: text_color.value,
    onUpdate: (newState) => {
      bg_color.value = newState.bgcolor
      text_color.value = newState.textcolor
    }
  })

  // Undo: restore the last saved state.
  editor.addButton({
    domNode: cancelbtn,
    callback: () => {
      editor.actionCancel()
    }
  })

  // Save button
  editor.addButton({
    domNode: savebtn,
    callback: () => {
      editor.actionSave(getCsrfToken(savebtn))
    },
    csrf_token: getCsrfToken(savebtn)
  })

  // Exit button
  editor.addButton({
    domNode: previewbtn,
    callback: () => { window.location = baseUrl() },
    csrf_token: getCsrfToken(previewbtn)
  })

  // Background color selector
  editor.addButton({
    domNode: bg_color,
    type: 'input',
    callback: (e) => {
      editor.bgColor = e.target.value
    }
  })

  // Text color selector
  editor.addButton({
    domNode: text_color,
    type: 'input',
    callback: (e) => {
      editor.textColor = e.target.value
    }
  })

  // Font family selector
  editor.addButton({
    domNode: font_family,
    type: 'input',
    callback: (e) => {
      editor.fontFamily = e.target.value
    }
  })

  // Horizontal drag-scroll for the tool row.
  enableDragScroll(document.querySelector('.editor-dock__scroller'))
})
