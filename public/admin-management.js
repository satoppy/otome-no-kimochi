(() => {
    'use strict';

    const forms = [...document.querySelectorAll('[data-management-form]')];
    if (!forms.length) return;

    const snapshot = form => JSON.stringify(
        [...new FormData(form)].filter(([name]) => name.startsWith('row['))
    );
    const initialValues = new Map(forms.map(form => [form, snapshot(form)]));
    const hasChanges = (except = null) => forms.some(form => form !== except
        && (form.dataset.unsaved === 'true' || snapshot(form) !== initialValues.get(form)));
    const message = '未保存の変更があります。保存せずに移動しますか？';
    let navigating = false;

    // 再読み込み・タブを閉じる・ブラウザーの戻る操作は、標準の確認画面を使う。
    const beforeUnload = event => {
        if (!navigating && hasChanges()) {
            event.preventDefault();
            event.returnValue = '';
        }
    };

    const update = () => {
        const dirty = hasChanges();
        if (dirty) {
            window.addEventListener('beforeunload', beforeUnload);
        } else {
            window.removeEventListener('beforeunload', beforeUnload);
        }
    };

    forms.forEach(form => {
        form.addEventListener('input', update);
        form.addEventListener('change', update);
        form.addEventListener('reset', () => setTimeout(update, 0));
    });

    document.addEventListener('click', event => {
        if (event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        const link = event.target.closest('a[href]');
        if (!link || link.hasAttribute('download') || (link.target && link.target !== '_self')) return;

        const url = new URL(link.href);
        if (!['http:', 'https:'].includes(url.protocol)) return;
        if (url.hash && url.origin === location.origin && url.pathname === location.pathname && url.search === location.search) return;

        if (hasChanges() && !window.confirm(message)) {
            event.preventDefault();
            return;
        }
        // 確認済みの移動では、beforeunload の確認を重ねて出さない。
        navigating = true;
    });

    document.addEventListener('submit', event => {
        if (event.defaultPrevented) return;
        if (event.target.matches('[data-article-delete]')) {
            let confirmation = `記事 No ${event.target.dataset.articleNo} を削除しますか？削除すると元に戻せません。`;
            if (hasChanges()) confirmation += '\nこの画面の未保存の変更も失われます。';
            if (!window.confirm(confirmation)) {
                event.preventDefault();
                return;
            }
            navigating = true;
            return;
        }
        // 保存する記事以外の入力は送信されないため、変更がある場合だけ確認する。
        const savingArticle = forms.includes(event.target);
        const confirmation = savingArticle
            ? 'ほかの記事に未保存の変更があります。この記事だけを保存し、ほかの変更を破棄しますか？'
            : message;
        if (hasChanges(savingArticle ? event.target : null) && !window.confirm(confirmation)) {
            event.preventDefault();
            return;
        }
        navigating = true;
    });

    window.addEventListener('pageshow', () => {
        navigating = false;
        update();
    });
    update();
})();
