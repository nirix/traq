/*!
 * Traq
 * Copyright (C) 2009-2026 Jack Polgar
 * Copyright (C) 2012-2026 Traq.io
 * https://github.com/nirix
 * http://traq.io
 *
 * This file is part of Traq.
 *
 * Traq is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; version 3 only.
 *
 * Traq is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with Traq. If not, see <http://www.gnu.org/licenses/>.
 */

import Alpine from 'alpinejs'
import { csrfFetch } from '../lib/http'

Alpine.data('popoverConfirm', ({ position = 'center', message, success, remote, post, method }) => ({
  open: false,
  loading: false,
  el: null as unknown as HTMLDivElement,
  acceptBtn: null as unknown as HTMLButtonElement,
  cancelBtn: null as unknown as HTMLButtonElement,
  resizeEvent: null as unknown as () => void,

  init() {
    const el = document.createElement('div')
    el.id = 'popover-confirm'
    el.classList.add('popover-confirm')
    this.el = el

    const messageEl = document.createElement('div')
    messageEl.textContent = message ?? 'Are you sure?'
    messageEl.classList.add('popover-confirm-content')

    const actionsEl = document.createElement('div')
    actionsEl.classList.add('popover-confirm-actions')

    this.cancelBtn = document.createElement('button')
    this.cancelBtn.classList.add('btn-secondary', 'btn-sm')
    this.cancelBtn.textContent = window.language.no
    this.cancelBtn.addEventListener('click', () => {
      this.open = false
    })

    this.acceptBtn = document.createElement('button')
    this.acceptBtn.classList.add('btn-danger', 'btn-sm')
    this.acceptBtn.textContent = window.language.yes
    this.acceptBtn.addEventListener('click', () => {
      if (remote) {
        this.loading = true

        csrfFetch(remote, {
          method: method ?? 'post',
          headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
          },
        }).then((resp) => {
          if (resp.ok) {
            this.open = false
            this.loading = false
            success(resp)
          } else {
            console.error(resp.statusText)
          }
        })

        return
      }

      if (post) {
        if (post === true) {
          post = this.$el.getAttribute('href')
        }

        const form = document.createElement('form')
        form.setAttribute('method', 'post')
        form.setAttribute('action', post)
        form.id = 'popover-confirm-post-form'

        const csrfInput = document.createElement('input')
        csrfInput.setAttribute('name', '_csrf_token')
        csrfInput.setAttribute('value', window.traq.csrf_token)
        form.append(csrfInput)

        // set input value for _method
        if (method) {
          const methodInput = document.createElement('input')
          methodInput.setAttribute('name', '_method')
          methodInput.setAttribute('value', method)
          form.append(methodInput)
        }

        document.body.append(form)
        form.submit()
      }

      this.open = false

      if (success) {
        success()
      }
    })

    actionsEl.append(this.cancelBtn)
    actionsEl.append(this.acceptBtn)

    el.append(messageEl)
    el.append(actionsEl)

    this.$watch('open', () => {
      if (this.open) {
        this.openPopover()
        return
      }

      this.closePopover()
    })

    this.$watch('loading', () => {
      if (this.loading) {
        this.acceptBtn.innerHTML = '<span class="fas fa-fw fa-spin fa-circle-notch"></span>'
      } else {
        this.acceptBtn.textContent = window.language.yes
      }
    })
  },

  toggle() {
    this.open = !this.open
  },

  openPopover() {
    document.body.prepend(this.el)

    this.position()

    // Focus the safe option so Enter doesn't confirm the action.
    this.cancelBtn.focus({ preventScroll: true })

    this.resizeEvent = () => {
      this.position()
    }
    window.addEventListener('resize', this.resizeEvent)
  },

  position() {
    const rootRect = this.$root.getBoundingClientRect()
    const rect = this.el.getBoundingClientRect()
    const top = rootRect.y + rootRect.height + 10 + window.scrollY

    let right
    if (position === 'center') {
      right = rootRect.right - rect.width / 2 - rootRect.width / 2
    } else {
      right = rootRect.right - rect.width
    }

    const maxLeft = document.documentElement.clientWidth - rect.width - 8
    const left = Math.max(8, Math.min(right, maxLeft))

    // Point the arrow at the middle of the trigger, kept clear of the rounded corners.
    const triggerCenter = rootRect.left + rootRect.width / 2
    const arrowLeft = Math.max(16, Math.min(triggerCenter - left, rect.width - 16))

    this.el.style.top = `${top}px`
    this.el.style.left = `${left}px`
    this.el.style.setProperty('--popover-arrow-left', `${arrowLeft}px`)
  },

  close() {
    this.open = false
  },

  closePopover() {
    window.removeEventListener('resize', this.resizeEvent)
    this.el.remove()
  },
}))
