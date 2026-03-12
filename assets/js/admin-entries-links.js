;(function($) {
    'use strict';

    function linkifyText(text) {
        if (!text) {
            return '';
        }

        // Regex simples para capturar URLs http(s)
        var urlRegex = /(https?:\/\/[^\s"']+)/g;

        return text.replace(urlRegex, function(url) {
            var escapedUrl = url.replace(/"/g, '&quot;');
            return '<a href="' + escapedUrl + '" target="_blank" rel="noopener noreferrer">' + url + '</a>';
        });
    }

    function linkifyUploadField() {
        // Estrutura específica da tela de entrada do Fluent Forms
        var labels = $('.wpf_entry_label').filter(function() {
            return $(this).text().trim() === 'Upload de imagens';
        });

        if (labels.length) {
            labels.each(function() {
                var $label = $(this);
                var $value = $label.siblings('.wpf_entry_value');

                if (!$value.length) {
                    return;
                }

                // Evita processar várias vezes o mesmo elemento
                if ($value.data('ffImageLinksDone')) {
                    return;
                }

                var originalText = $value.text().trim();
                if (!originalText) {
                    return;
                }

                var html = linkifyText(originalText);
                $value.html(html);
                $value.data('ffImageLinksDone', true);
            });
            return;
        }

        // Fallback genérico para outras possíveis estruturas
        var genericLabels = $('table tr th, table tr td, .ff_entry_label, dt').filter(function() {
            return $(this).text().trim() === 'Upload de imagens';
        });

        genericLabels.each(function() {
            var $label = $(this);
            var $valueCell = $label.next('td');

            if (!$valueCell.length && $label.parent().is('tr')) {
                $valueCell = $label.parent().find('td').last();
            }

            if (!$valueCell.length) {
                var $dd = $label.next('dd');
                if ($dd.length) {
                    $valueCell = $dd;
                }
            }

            if (!$valueCell.length) {
                return;
            }

            if ($valueCell.data('ffImageLinksDone')) {
                return;
            }

            var originalText = $valueCell.text().trim();
            if (!originalText) {
                return;
            }

            var html = linkifyText(originalText);
            $valueCell.html(html);
            $valueCell.data('ffImageLinksDone', true);
        });
    }

    $(document).ready(function() {
        // Primeira tentativa logo após o carregamento do DOM
        linkifyUploadField();

        // Para telas carregadas dinamicamente via Vue/AJAX,
        // observa mudanças no container principal do Fluent Forms.
        var target = document.querySelector('#wpbody-content') || document.body;
        if (!target || typeof MutationObserver === 'undefined') {
            // Fallback: tenta algumas vezes com delay
            var attempts = 0;
            var intervalId = setInterval(function () {
                linkifyUploadField();
                attempts++;
                if (attempts >= 10) {
                    clearInterval(intervalId);
                }
            }, 500);
            return;
        }

        var debounceTimer = null;

        var observer = new MutationObserver(function() {
            // Debounce para evitar chamadas em excesso
            if (debounceTimer) {
                clearTimeout(debounceTimer);
            }
            debounceTimer = setTimeout(function() {
                linkifyUploadField();
            }, 150);
        });

        observer.observe(target, {
            childList: true,
            subtree: true
        });
    });

})(jQuery);

