;(function($){
    'use strict';

    function handleImageUploadChange(event) {
        const input = event.target;
        const form  = input.closest('form');

        if (!form) {
            return;
        }

        const files       = input.files;
        const maxFiles    = 3;
        const maxSize     = 2 * 1024 * 1024; // 2MB
        const allowedMime = [
            'image/jpeg',
            'image/png',
            'image/webp',
            'image/gif'
        ];

        const wrapper   = input.closest('.ff-el-group');
        const listEl    = wrapper ? wrapper.querySelector('.ff-image-upload-list') : null;
        const errorEl   = wrapper ? wrapper.querySelector('.ff-image-upload-errors') : null;

        if (listEl) {
            listEl.innerHTML = '';
        }
        if (errorEl) {
            errorEl.textContent = '';
        }

        if (!files || !files.length) {
            return;
        }

        if (files.length > maxFiles) {
            if (errorEl) {
                errorEl.textContent = 'Você pode enviar no máximo 3 imagens.';
            }
            input.value = '';
            return;
        }

        const toUpload = [];

        for (let i = 0; i < files.length; i++) {
            const file = files[i];

            if (file.size > maxSize) {
                if (errorEl) {
                    errorEl.textContent = 'Cada imagem deve ter no máximo 2MB.';
                }
                input.value = '';
                return;
            }

            if (!allowedMime.includes(file.type)) {
                if (errorEl) {
                    errorEl.textContent = 'Formato inválido. Use JPG, PNG, WEBP ou GIF.';
                }
                input.value = '';
                return;
            }

            toUpload.push(file);
        }

        if (!toUpload.length) {
            return;
        }

        const formData = new FormData();
        formData.append('action', 'ff_image_upload_field_upload');
        if (window.ffImageUploadField && window.ffImageUploadField.nonce) {
            formData.append('nonce', window.ffImageUploadField.nonce);
        }
        toUpload.forEach(file => {
            formData.append('files[]', file);
        });

        const ajaxUrl = (window.ffImageUploadField && window.ffImageUploadField.ajaxUrl) ||
            (window.fluentFormVars && window.fluentFormVars.ajaxUrl) ||
            (window.wp && window.wp.ajax && window.wp.ajax.settings && window.wp.ajax.settings.url);

        if (!ajaxUrl) {
            if (errorEl) {
                errorEl.textContent = 'Erro ao localizar o endpoint de upload.';
            }
            return;
        }

        fetch(ajaxUrl, {
            method: 'POST',
            body: formData,
            credentials: 'same-origin'
        })
            .then(response => response.json())
            .then(json => {
                if (!json || !json.success || !json.data || !Array.isArray(json.data.urls)) {
                    throw new Error((json && json.data && json.data.message) || 'Falha no upload de imagens.');
                }

                if (!listEl) {
                    return;
                }

                listEl.innerHTML = '';

                json.data.urls.forEach((url, index) => {
                    const span = document.createElement('span');
                    span.className = 'ff-upload-preview';
                    span.dataset.src = url;
                    span.textContent = 'Imagem ' + (index + 1);
                    listEl.appendChild(span);
                });
            })
            .catch(error => {
                if (errorEl) {
                    errorEl.textContent = error.message || 'Erro ao enviar as imagens.';
                }
                input.value = '';
                if (listEl) {
                    listEl.innerHTML = '';
                }
            });
    }

    document.addEventListener('change', function(event){
        const target = event.target;
        if (target && target.matches('input[type="file"][name="ff_image_upload"]')) {
            handleImageUploadChange(event);
        }
    });

})(jQuery);