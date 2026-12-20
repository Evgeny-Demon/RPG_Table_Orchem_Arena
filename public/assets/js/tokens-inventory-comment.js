(function () {
    'use strict';

    if (window.__tokensCommentBound) return;
    window.__tokensCommentBound = true;

    // Не даём drag перехватывать клики по форме/кнопкам
    document.addEventListener('mousedown', function (e) {
        var t = e.target;
        if (t && t.closest && t.closest('.token-inventory-cell__view, .token-inventory-cell__form')) {
            e.stopPropagation();
        }
    }, true);

    // Клик по ✎ — открыть редактирование
    document.addEventListener('click', function (e) {
        var btn = e.target && e.target.closest ? e.target.closest('.token-inventory-cell__edit-btn') : null;
        if (!btn) return;

        e.preventDefault();
        e.stopPropagation();

        var cell = btn.closest('.token-inventory-cell');
        if (!cell) return;

        cell.classList.add('is-editing');
        cell.setAttribute('draggable', 'false');

        var ta = cell.querySelector('.token-inventory-cell__textarea');
        if (ta) {
            ta.focus();
            ta.setSelectionRange(ta.value.length, ta.value.length);
        }
    }, true);

    // Клик по ✕ — отмена
    document.addEventListener('click', function (e) {
        var btn = e.target && e.target.closest ? e.target.closest('.token-inventory-cell__cancel') : null;
        if (!btn) return;

        e.preventDefault();
        e.stopPropagation();

        var cell = btn.closest('.token-inventory-cell');
        if (!cell) return;

        cell.classList.remove('is-editing');
        cell.setAttribute('draggable', 'true');

        var ta = cell.querySelector('.token-inventory-cell__textarea');
        if (ta) ta.value = cell.dataset.tokenComment || '';
    }, true);

    // Сабмит формы — AJAX POST
    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (!form || !form.classList || !form.classList.contains('token-inventory-cell__form')) return;

        e.preventDefault();
        e.stopPropagation();

        var cell = form.closest('.token-inventory-cell');
        if (!cell) return;

        var ta = form.querySelector('textarea[name="text"]');
        var saveBtn = form.querySelector('.token-inventory-cell__save');
        var cancelBtn = form.querySelector('.token-inventory-cell__cancel');
        if (!ta) return;

        var text = ta.value;
        var origSave = saveBtn ? saveBtn.textContent : 'OK';
        if (saveBtn) { saveBtn.disabled = true; saveBtn.textContent = '...'; }
        if (cancelBtn) cancelBtn.disabled = true;

        var fd = new FormData(form); // уже содержит action_id, token_id и text
        var url = form.getAttribute('action') || window.location.href;

        fetch(url, {
            method: 'POST',
            body: fd,
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function (r) {
            if (!r.ok) throw new Error('HTTP ' + r.status);
            return r.text();
        })
        .then(function () {
            cell.dataset.tokenComment = text;

            var view = cell.querySelector('.token-inventory-cell__comment');
            if (view) view.textContent = text.trim() !== '' ? text : '—';

            cell.classList.remove('is-editing');
            cell.setAttribute('draggable', 'true');

            if (saveBtn) { saveBtn.disabled = false; saveBtn.textContent = origSave; }
            if (cancelBtn) cancelBtn.disabled = false;
        })
        .catch(function (err) {
            console.error('[save-comment]', err);
            if (saveBtn) { saveBtn.disabled = false; saveBtn.textContent = 'Ошибка'; }
            if (cancelBtn) cancelBtn.disabled = false;
            setTimeout(function () {
                if (saveBtn) saveBtn.textContent = origSave;
            }, 1500);
        });
    }, true);

    // Ctrl+Enter — сохранить
    document.addEventListener('keydown', function (e) {
        if (e.key !== 'Enter' || !e.ctrlKey) return;
        var ta = e.target;
        if (!ta || !ta.classList || !ta.classList.contains('token-inventory-cell__textarea')) return;
        e.preventDefault();
        var form = ta.closest('form');
        if (!form) return;
        if (form.requestSubmit) form.requestSubmit();
        else form.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));
    }, true);
})();