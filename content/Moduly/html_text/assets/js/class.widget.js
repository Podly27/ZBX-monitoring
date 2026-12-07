class CWidgetHtmlText extends CWidget {
    setContents(response) {
        super.setContents(response);

        const frame = this._body.querySelector('.html-text-frame');
        this._html_document = frame?.getAttribute('srcdoc') ?? null;
        this._applyScrollMode();
        this._startLiveClock();
    }

    onActivate() { this._startLiveClock(); }
    onDeactivate() { clearInterval(this._clock_interval); this._clock_interval = null; }

    _startLiveClock() {
        clearInterval(this._clock_interval);
        if (/<!-- ZBX_LIVE_CLOCK(?::[0-9a-fA-F]{6})? -->/.test(this._html_document || '')) {
            this._clock_interval = setInterval(() => this._applyScrollMode(), 15000);
        }
    }

    _clockMarkup(color = '81c784') {
        const now = new Date(), minute = now.getMinutes() + now.getSeconds() / 60;
        const hour = (now.getHours() % 12) * 30 + minute / 2;
        const date = new Intl.DateTimeFormat('cs-CZ', {day:'numeric', month:'long', year:'numeric'}).format(now);
        return `<div style="display:flex;align-items:center;gap:24px;white-space:nowrap">
          <svg width="120" height="120" viewBox="0 0 120 120" role="img" aria-label="Analogové hodiny">
           <circle cx="60" cy="60" r="55" fill="#f7f8f9" stroke="#${color}" stroke-width="4"/>
           ${Array.from({length:12},(_,i)=>`<line x1="60" y1="10" x2="60" y2="${i%3===0?19:15}" stroke="#${color}" stroke-width="${i%3===0?3:2}" transform="rotate(${i*30} 60 60)"/>`).join('')}
           <line x1="60" y1="65" x2="60" y2="31" stroke="#26383f" stroke-width="5" stroke-linecap="round" transform="rotate(${hour} 60 60)"/>
           <line x1="60" y1="66" x2="60" y2="20" stroke="#${color}" stroke-width="3" stroke-linecap="round" transform="rotate(${minute*6} 60 60)"/>
           <circle cx="60" cy="60" r="4" fill="#${color}"/>
          </svg><span style="font-weight:600;font-size:20px;color:#1f2c33">${date}</span></div>`;
    }

    onEdit() {
        super.onEdit();
        this._applyScrollMode();
    }

    _applyScrollMode() {
        const frame = this._body?.querySelector('.html-text-frame');
        if (frame === null || frame === undefined || this._html_document === null
                || this._html_document === undefined) {
            return;
        }

        // Change srcdoc from the parent: the sandboxed frame has an opaque origin.
        // Keep scrolling available while hiding its bars in view mode.
        const document = this._html_document.replace(/<!-- ZBX_LIVE_CLOCK(?::([0-9a-fA-F]{6}))? -->/,
            (_, color) => this._clockMarkup(color));
        frame.srcdoc = this.isEditMode()
            ? document
            : document.replace('</head>',
                '<style>html,body{scrollbar-width:none!important}'
                + 'html::-webkit-scrollbar,body::-webkit-scrollbar{display:none!important}</style></head>');
    }
}
