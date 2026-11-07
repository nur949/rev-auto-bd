{{-- Rich text editor for every textarea[data-editor] on the page. Saved HTML is cleaned by App\Support\HtmlSanitizer. --}}
@once
@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/tinymce@7.6.1/tinymce.min.js" referrerpolicy="origin"></script>
<script>
(() => {
    if (!window.tinymce || !document.querySelector('textarea[data-editor]')) {
        return;
    }

    const uploadUrl = @js(route('admin.editor.upload'));
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
    const dark = document.documentElement.getAttribute('data-bs-theme') === 'dark';

    const upload = (blob, filename) => {
        const data = new FormData();
        data.append('file', blob, filename);

        return fetch(uploadUrl, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
            body: data,
        }).then(async (response) => {
            const json = await response.json().catch(() => ({}));
            if (!response.ok || !json.location) {
                throw new Error(json.errors?.file?.[0] ?? json.message ?? 'Upload failed. Use a JPG, PNG or WebP under 2 MB.');
            }
            return json.location;
        });
    };

    tinymce.init({
        selector: 'textarea[data-editor]',
        license_key: 'gpl',
        height: 460,
        menubar: false,
        branding: false,
        promotion: false,
        skin: dark ? 'oxide-dark' : 'oxide',
        content_css: dark ? 'dark' : 'default',
        plugins: 'lists link image table media autoresize code fullscreen',
        toolbar: 'undo redo | blocks | bold italic underline | bullist numlist blockquote | link image media table | removeformat code fullscreen',
        block_formats: 'Paragraph=p; Heading 2=h2; Heading 3=h3; Heading 4=h4',
        content_style: 'body{font-family:Inter,"Hind Siliguri",system-ui,sans-serif;font-size:15px;line-height:1.7;max-width:72ch} img{max-width:100%;height:auto}',
        relative_urls: false,
        remove_script_host: false,
        convert_urls: false,
        automatic_uploads: true,
        paste_data_images: true,
        image_dimensions: false,
        file_picker_types: 'image',
        images_upload_handler: (blobInfo) => upload(blobInfo.blob(), blobInfo.filename())
            .catch((error) => Promise.reject({ message: error.message, remove: true })),
        file_picker_callback: (callback) => {
            const input = document.createElement('input');
            input.type = 'file';
            input.accept = 'image/jpeg,image/png,image/webp';
            input.addEventListener('change', () => {
                const file = input.files[0];
                if (!file) {
                    return;
                }
                upload(file, file.name)
                    .then((url) => callback(url, { alt: '' }))
                    .catch((error) => tinymce.activeEditor?.notificationManager.open({ text: error.message, type: 'error' }));
            });
            input.click();
        },
    });

    // TinyMCE edits inside an iframe, so its content has to be copied back before the form posts.
    document.addEventListener('submit', () => tinymce.triggerSave(), true);
})();
</script>
@endpush
@endonce
