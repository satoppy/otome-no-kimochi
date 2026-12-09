// HTMLの入力を手伝うだけのボタン。記事の保存・公開判定はPHPで行います。
(() => {
    const body = document.getElementById('article-body');
    if (!body) return;

    const form = body.form;
    const message = document.getElementById('editor-message');
    const panel = document.querySelector('.om-editor-upload');
    const fileInput = document.getElementById('upload-image');
    const altInput = document.getElementById('upload-alt');
    const uploadButton = document.getElementById('upload-insert');
    let uploading = false;

    function insert(html, inline = false, selectionStart = 0, selectionLength = html.length) {
        const start = body.selectionStart;
        const end = body.selectionEnd;
        const before = !inline && start > 0 && body.value[start - 1] !== '\n' ? '\n\n' : '';
        const after = !inline && end < body.value.length && body.value[end] !== '\n' ? '\n\n' : '';
        body.setRangeText(before + html + after, start, end, 'end');
        body.focus();
        body.setSelectionRange(start + before.length + selectionStart, start + before.length + selectionStart + selectionLength);
        body.dispatchEvent(new Event('input', { bubbles: true }));
    }

    document.querySelectorAll('[data-insert-tag]').forEach(button => {
        button.addEventListener('click', () => {
            const tag = button.dataset.insertTag;
            const selected = body.value.slice(body.selectionStart, body.selectionEnd);
            let text = selected || ({ h2: '見出し', h3: '小見出し', p: '本文', blockquote: '引用文', strong: '強調する文字' }[tag] || '項目');
            if (tag === 'ul' || tag === 'ol') {
                text = text.split(/\r?\n/).filter(line => line.trim() !== '').map(line => `    <li>${line}</li>`).join('\n');
                insert(`<${tag}>\n${text}\n</${tag}>`);
            } else if (tag === 'blockquote') {
                insert(`<blockquote>\n    <p>${text}</p>\n</blockquote>`, false, 20, text.length);
            } else {
                insert(`<${tag}>${text}</${tag}>`, tag === 'strong', tag.length + 2, text.length);
            }
            message.textContent = 'タグを挿入しました。内容を編集して「保存する」を押してください。';
        });
    });

    function escapeAttribute(value) {
        return value.replace(/[&<>"']/g, character => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[character]));
    }

    uploadButton.addEventListener('click', async () => {
        const file = fileInput.files[0];
        if (!file) {
            message.textContent = '画像ファイルを選んでください。';
            fileInput.focus();
            return;
        }
        if (file.size > 2 * 1024 * 1024) {
            message.textContent = '画像は2MB以内にしてください。';
            return;
        }
        const data = new FormData();
        data.append('image', file);
        data.append('alt', altInput.value);
        data.append('_token', panel.dataset.uploadToken);
        const insertionPoint = body.selectionStart;
        // 通信中は本文の編集を止め、アップロード開始時の位置を覚えておく。
        uploading = true;
        body.readOnly = true;
        form.querySelectorAll('button').forEach(button => { button.disabled = true; });
        message.textContent = '画像をアップロードしています…';
        try {
            const response = await fetch(panel.dataset.uploadUrl, { method: 'POST', body: data, credentials: 'same-origin', signal: AbortSignal.timeout(60000) });
            if (!response.headers.get('content-type')?.includes('application/json')) {
                throw new Error('アップロードできませんでした。ログイン状態と通信状況を確認してください。');
            }
            const result = await response.json();
            if (!response.ok) throw new Error(result.error || 'アップロードできませんでした。');
            // 保存前に画像タグを消した場合も、PHP側でそのファイルを片付けられるよう記録する。
            const uploaded = document.createElement('input');
            uploaded.type = 'hidden';
            uploaded.name = 'uploaded_images[]';
            uploaded.value = result.src;
            form.append(uploaded);
            const html = `<img src="${escapeAttribute(result.src)}" alt="${escapeAttribute(result.alt)}" width="${result.width}" height="${result.height}">`;
            // 選択した文字は消さず、その直前に画像を挿入する。
            body.setSelectionRange(insertionPoint, insertionPoint);
            insert(html, false, html.length, 0);
            fileInput.value = '';
            altInput.value = '';
            panel.open = false;
            message.textContent = '画像を挿入しました。「保存する」を押すと記事に反映されます。';
        } catch (error) {
            message.textContent = error.name === 'TimeoutError' ? '時間がかかりすぎたため中断しました。通信状況を確認して再度お試しください。' : error.message;
        } finally {
            uploading = false;
            body.readOnly = false;
            form.querySelectorAll('button').forEach(button => { button.disabled = false; });
        }
    });
    form.addEventListener('submit', event => { if (uploading) event.preventDefault(); });
})();
