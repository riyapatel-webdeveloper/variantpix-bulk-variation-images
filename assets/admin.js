jQuery(function ($) {
    'use strict';
    if (typeof WCBVI153 === 'undefined') return;
    const t = WCBVI153.strings;
    let busy = false, key = '', groups = new Map();
    const panel = $('<section id="wcbvi153-panel"><div class="wcbvi153-head"><span class="dashicons dashicons-format-gallery" aria-hidden="true"></span><div><h2></h2><p></p></div></div><div class="wcbvi153-status" role="status" aria-live="polite"></div><div class="wcbvi153-groups"></div></section>');
    panel.find('h2').text(t.title); panel.find('p').text(t.description);
    const footer = $('<div class="wcbvi153-footer"></div>').appendTo(panel);
    const summary = $('<span class="wcbvi153-summary"></span>').appendTo(footer);
    const apply = $('<button type="button" class="button button-primary wcbvi153-apply"></button>').text(t.apply).appendTo(footer);
    const refresh = $('<button type="button" class="button"></button>').text(t.refresh).appendTo(footer);
    const productId = () => Number($('#post_ID').val());
    const eligible = () => $('#product-type').val() === 'variable' && productId() > 0 && $('#original_post_status').val() !== 'auto-draft';
    const dirty = () => Array.from(groups.values()).some(g => Object.keys(g.change).length);
    function status(msg, kind) { panel.find('.wcbvi153-status').attr('class', 'wcbvi153-status is-' + (kind || '')).text(msg || ''); }
    function controls() { panel.find('button').prop('disabled', busy); apply.prop('disabled', busy || !dirty()); summary.text(dirty() ? t.pending : t.noChanges); }
    function request(action, data) { return $.post(WCBVI153.ajaxUrl, Object.assign({action, nonce: WCBVI153.nonce, product_id: productId()}, data)); }
    function error(xhr) { status(xhr && xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message || t.error, 'error'); }
    function render() {
        const wrap = panel.find('.wcbvi153-groups').empty();
        groups.forEach(g => {
            const row = $('<div class="wcbvi153-row"></div>').appendTo(wrap);
            const label = $('<div class="wcbvi153-value"></div>').appendTo(row);
            $('<strong></strong>').text(g.label).appendTo(label);
            $('<span class="wcbvi153-count"></span>').text(t.variations + ' ' + g.count).appendTo(label);
            if (Object.keys(g.change).length) { row.addClass('is-dirty'); $('<span class="wcbvi153-pending"></span>').text(t.pending).appendTo(label); }
            const main = $('<div class="wcbvi153-control"></div>').appendTo(row);
            const gallery = $('<div class="wcbvi153-control"></div>').appendTo(row);
            function button(parent, label, fn, secondary) { return $('<button type="button" class="button"></button>').toggleClass('wcbvi153-clear', !!secondary).text(label).attr('aria-label', label + ' — ' + g.label).on('click', fn).appendTo(parent); }
            $('<strong class="wcbvi153-field"></strong>').text(t.mainTitle).appendTo(main);
            const preview = $('<div class="wcbvi153-media"></div>').appendTo(main);
            if (g.url) $('<img class="wcbvi153-preview" alt="">').attr('src', g.url).appendTo(preview);
            else $('<span class="dashicons dashicons-format-image wcbvi153-placeholder" aria-hidden="true"></span>').appendTo(preview);
            if (g.mixedMain) $('<span></span>').text(t.mixed).appendTo(preview);
            const ma = $('<div class="wcbvi153-actions"></div>').appendTo(main);
            button(ma, t.chooseMain, () => choose(g, false));
            button(ma, t.clear, () => { g.change.image_id = 0; g.url = ''; g.mixedMain = false; render(); }, true).attr('aria-label', t.clearMain + ' — ' + g.label);
            $('<strong class="wcbvi153-field"></strong>').text(t.galleryTitle).appendTo(gallery);
            const thumbs = $('<div class="wcbvi153-media"></div>').appendTo(gallery);
            if (!g.mixedGallery) g.urls.slice(0, 5).forEach(url => { if (url) $('<img class="wcbvi153-preview" alt="">').attr('src', url).appendTo(thumbs); });
            if (!thumbs.children().length) $('<span class="dashicons dashicons-format-gallery wcbvi153-placeholder" aria-hidden="true"></span>').appendTo(thumbs);
            $('<span class="wcbvi153-gallery-count"></span>').text(g.mixedGallery ? t.mixed : g.ids.length ? t.galleryCount + ' ' + g.ids.length : t.galleryNone).appendTo(thumbs);
            const ga = $('<div class="wcbvi153-actions"></div>').appendTo(gallery);
            button(ga, t.chooseGallery, () => choose(g, true));
            button(ga, t.clear, () => { g.change.gallery_ids = []; g.ids = []; g.urls = []; g.mixedGallery = false; render(); }, true).attr('aria-label', t.clearGallery + ' — ' + g.label);
        });
        controls();
    }
    function choose(g, multiple) {
        if (busy) return;
        const frame = wp.media({title: multiple ? t.galleryTitle : t.mainTitle, button: {text: multiple ? t.useGallery : t.useMain}, library: {type:'image'}, multiple});
        busy = true; controls();
        frame.on('open', () => { if (multiple && !g.mixedGallery) g.ids.forEach(id => { const a = wp.media.attachment(id); a.fetch(); frame.state().get('selection').add(a); }); });
        frame.on('select', () => {
            const items = frame.state().get('selection').toJSON();
            if (multiple) { g.ids = items.map(a => Number(a.id)); g.urls = items.map(a => a.sizes && a.sizes.thumbnail ? a.sizes.thumbnail.url : a.url); g.change.gallery_ids = g.ids; g.mixedGallery = false; }
            else if (items.length) { const a = items[0]; g.change.image_id = Number(a.id); g.url = a.sizes && a.sizes.thumbnail ? a.sizes.thumbnail.url : a.url; g.mixedMain = false; }
            render();
        });
        frame.on('close', () => { busy = false; controls(); });
        frame.open();
    }
    function load(message) {
        if (busy || !eligible()) return;
        busy = true; groups.clear(); render(); status(t.loading, 'loading');
        request('wcbvi153_get_variations', {}).done(res => {
            if (!res || !res.success) { status(res && res.data && res.data.message || t.error, 'error'); return; }
            key = res.data.attributes.length ? res.data.attributes[0].key : '';
            if (key) res.data.variations.forEach(row => {
                const attr = row.attributes[key] || {value:'', label:t.any};
                const ids = row.gallery_ids || [];
                if (!groups.has(attr.value)) groups.set(attr.value, {value:attr.value,label:attr.label, count:0, image:row.image_id, url:row.image_url, ids, urls:row.gallery_urls || [], change:{}, mixedMain:false,mixedGallery:false});
                const g = groups.get(attr.value); g.count++;
                if (g.image !== row.image_id) { g.mixedMain = true; g.url = ''; }
                if (JSON.stringify(g.ids) !== JSON.stringify(ids)) g.mixedGallery = true;
            });
            status(message || (groups.size ? '' : t.noVariations), message ? 'success' : '');
        }).fail(error).always(() => { busy = false; render(); });
    }
    apply.on('click', () => {
        if (busy || !eligible() || !dirty() || !window.confirm(t.confirm)) return;
        const changes = Array.from(groups.values()).filter(g => Object.keys(g.change).length).map(g => Object.assign({value:g.value},g.change));
        busy = true; controls(); status(t.applying,'loading');
        request('wcbvi153_apply_images', {attribute_key:key, groups:JSON.stringify(changes)}).done(res => {
            busy = false;
            if (res && res.success) load(res.data.message || t.success);
            else { status(res && res.data && res.data.message || t.error,'error'); controls(); }
        }).fail(xhr => { busy = false; error(xhr); controls(); });
    });
    refresh.on('click', () => { if (!dirty() || window.confirm(t.discard)) load(); });
    function sync() { panel.toggle(eligible()); if (eligible() && !dirty()) load(); }
    const target = $('#variable_product_options');
    if (!target.length) return;
    target.prepend(panel); sync();
    $('#product-type').on('change', sync);
    $(document).on('woocommerce_variations_added woocommerce_variations_removed woocommerce_variations_saved', () => { if (!dirty()) load(); });
});
