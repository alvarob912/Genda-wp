jQuery(document).ready(function ($) {

    // //Capture any click on the page (commented out for debugging)
    /*
    $(document).on('click', '*', function (event) {
        console.log('Clicked element:', {
            id: event.target.id || 'No ID',
            class: event.target.className || 'No Class',
            tag: $(event.target).prop('tagName'),
            text: $(event.target).text().trim() || 'No Text',
            parent: $(event.target).closest('tr').length ? $(event.target).closest('tr').html() : 'No parent <tr>'
        });
    });
    */

    // Get the WordPress nonce value from the hidden input
    function getNonce() {
        return $('#_wpnonce').val();
    }

    // Get the file name from the table row of the clicked button
    function getFileNameFromRow(button) {
        return $(button).closest("tr").find("td:eq(1)").text();
    }

    // Display a toast notification with a message and type
    function showToast(message, type = 'ok') {
        $('body').showToast(message, 4000, type);
    }

    // Handle AJAX errors and display an alert
    function handleAjaxError(request, status, error, message) {
        $('#database_backup_zip_snake').hide();
        console.log(request.responseText);
        console.log(error);
        console.log(status);
        alert(message);
    }



    // Função postAjax
    function postAjax(url, data, successCallback, errorCallback) {
        $.ajax({
            url: ajaxurl, // URL padrão do WordPress para AJAX
            type: 'POST',
            data: $.extend({ action: url }, data), // Adiciona o parâmetro 'action'
            dataType: 'json',
            timeout: 600000, // 10 minutos
            success: successCallback,
            error: errorCallback
        });
    }


    // Handle dismissible notice
    $('#database_backup_an1 .notice-dismiss').click(function (event) {
        $.ajax({
            url: ajaxurl,
            method: 'POST',
            data: { action: 'database_backup_dismissible_notice' },
            success: function (data) {
                // console.log('OK');
            },
            error: function (errorThrown) {
                console.log(errorThrown);
            }
        });
    });

    // Handle copy backup action
    // Handle copy backup action
    $(document).off('click', '#database_backup_copy').on('click', '#database_backup_copy', function (event) {
        event.preventDefault();
        event.stopPropagation();

        $(this).hide();
        const file = getFileNameFromRow(this);
        $('#database-backup-spinner').show();

        // Enviamos o nonce e preparamos para receber uma resposta JSON
        postAjax('database_backup_ajax_copy', { database_backup_file: file, _wpnonce: getNonce() }, function (response) {
            $('#database-backup-spinner').hide();

            // Verificamos a propriedade 'success' (true/false) que o PHP envia
            if (response.success) {
                // Se for sucesso, pegamos a mensagem e a exibimos
                const successMessage = response.data.message || 'File copied successfully!';
                showToast(successMessage, 'ok');
            } else {
                // Se for um erro, pegamos a mensagem de erro específica e a exibimos
                const errorMessage = response.data.message || 'An unknown error occurred.';
                console.log('Server error response:', response); // Para depuração
                alert('Copy failed: ' + errorMessage);
            }
        }, function (req, status, err) {
            // Esta função de erro agora só será chamada para falhas de rede/servidor
            handleAjaxError(req, status, err, 'Error communicating with the server.');
        });
    });

    // Handle create backup action
    $(document).on('click', '#database-backup-run-backup', function (event) {
        event.preventDefault();
        event.stopImmediatePropagation();

        $('#database-backup-spinner').show();
        $('#database-backup-help-run').hide();
        $('#database-backup-run-backup').prop('disabled', true);

        postAjax('database_backup_ajax_create', { _wpnonce: backupSettings.nonce }, function (data) {
            $('#database_backup_zip_snake').hide();
            $('#database-backup-spinner').hide();
            $('#database-backup-help-run').show();
            $('#database-backup-run-backup').prop('disabled', false);

            let parsedData = typeof data === 'string' ? JSON.parse(data) : data;
            //console.log('Raw data:', data);
            //console.log('Parsed data:', parsedData);

            if (parsedData.status === 'ok') {
                showToast('The backup has been requested from the server and will run in the background.', 'ok');
                let pollAttempts = 0;
                const maxPollAttempts = 60; // 180 segundos
                const pollInterval = 3000; // 3 segundos

                function checkFileExists() {
                    postAjax('database_backup_ajax_check_file', {
                        database_backup_file: parsedData.filename,
                        _wpnonce: backupSettings.nonce
                    }, function (checkData) {
                        let parsedCheckData = typeof checkData === 'string' ? JSON.parse(checkData) : checkData;
                        //console.log('Raw checkData:', checkData);
                        //console.log('Parsed checkData:', parsedCheckData);
                        if (parsedCheckData.status === 'ok') {
                            postAjax('database_backup_ajax_compress', {
                                database_backup_file: parsedData.filename,
                                automatic: true,
                                _wpnonce: backupSettings.nonce


                                // ##################################################################
                                // ### INÍCIO DA SEÇÃO CORRIGIDA ###
                                // ##################################################################
                            }, function (compressData) {
                                //console.log('Raw compressData:', compressData);
                                // Não precisamos mais do 'parsedCompressData', a resposta já vem como objeto.

                                // O PHP agora nos dá uma resposta clara: { success: true/false, data: {...} }
                                if (compressData.success) {

                                    // A operação foi um sucesso. Mas a compressão ocorreu?
                                    // Vamos verificar o sinalizador que o PHP enviou em 'compressData.data.compressed'.
                                    if (compressData.data.compressed) {

                                        // SIM, A COMPRESSÃO OCORREU.
                                        // Somente neste caso, prosseguimos para verificar o arquivo .gz.
                                        showToast('Compression successful, verifying final file...', 'info');
                                        checkCompressedFile(parsedData.filename);

                                    } else {

                                        // NÃO, A COMPRESSÃO FOI PULADA (configuração desabilitada).
                                        // O trabalho terminou. Mostramos a mensagem do PHP e recarregamos a página.
                                        showToast(compressData.data.message || 'Backup created successfully!', 'ok');
                                        setTimeout(() => location.reload(), 3000);

                                    }

                                } else {
                                    // A OPERAÇÃO FALHOU NO SERVIDOR (o PHP enviou `wp_send_json_error`).
                                    // Mostramos a mensagem de erro que o PHP nos forneceu.
                                    const errorMessage = compressData.data.message || 'Compression failed with an unknown error.';
                                    showToast(errorMessage, 'error');
                                }

                                // ##################################################################
                                // ### FIM DA SEÇÃO CORRIGIDA ###
                                // ##################################################################

                            }, function (req, status, err) {
                                console.log('Compression AJAX error:', req.responseText, status, err);
                                // Em caso de erro de comunicação, podemos parar ou tentar verificar o arquivo de qualquer forma
                                // Parar é mais seguro.
                                handleAjaxError(req, status, err, 'Failed to communicate with the compression service.');
                            });
                        } else if (pollAttempts < maxPollAttempts) {
                            pollAttempts++;
                            showToast(`Waiting for backup file to be ready... (${pollAttempts + 1}/${maxPollAttempts})`, 'info');
                            setTimeout(checkFileExists, pollInterval);
                        } else {
                            showToast('Backup file not found or incomplete after polling.', 'error');
                        }
                    }, function (req, status, err) {
                        console.log('Check file AJAX error:', req.responseText, status, err);
                        handleAjaxError(req, status, err, 'Failed to check file existence');
                    });
                }

                function checkCompressedFile(filename) {
                    postAjax('database_backup_ajax_check_compressed_file', {
                        database_backup_file: filename,
                        _wpnonce: backupSettings.nonce
                    }, function (compressedData) {
                        let parsedCompressedData = typeof compressedData === 'string' ? JSON.parse(compressedData) : compressedData;
                        //console.log('Raw compressedData:', compressedData);
                        //console.log('Parsed compressedData:', parsedCompressedData);

                        // A função checkCompressedFile agora é chamada apenas quando o arquivo DEVE existir,
                        // então a lógica aqui pode ser mais simples.
                        if (parsedCompressedData.status === 'ok') {
                            showToast(parsedCompressedData.message || 'Backup file compressed and verified!', 'ok');
                            setTimeout(() => location.reload(), 2000);
                        } else {
                            console.log('Compressed file check error response:', parsedCompressedData);
                            showToast(parsedCompressedData.message || 'Verification of compressed file failed.', 'error');
                        }
                    }, function (req, status, err) {
                        console.log('Check compressed file AJAX error:', req.responseText, status, err);
                        handleAjaxError(req, status, err, 'Failed to check compressed file');
                    });
                }

                checkFileExists();
            } else {
                console.log('data.status length:', parsedData.status.length);
                console.log('data.status char codes:', parsedData.status.split('').map(c => c.charCodeAt(0)));
                console.log('Error data:', parsedData);
                alert('Fail to Create File. Check Dashboard Tab for Server Requirements.');
            }
        }, function (req, status, err) {
            console.log('Create backup AJAX error:', req.responseText, status, err);
            handleAjaxError(req, status, err, 'Fail to Create File');
        });
    });

    // Handle remove backup action
    //$(document).on('click', '#database_backup_remove', function (event) {
    $(document).off('click', '#database_backup_remove').on('click', '#database_backup_remove', function (event) {
        event.preventDefault();
        event.stopPropagation();

        if (!confirm("Are you sure you want to delete database backup?")) return;

        $(this).hide();
        const file = getFileNameFromRow(this);
        $('#database-backup-spinner').show();

        // highlight-start
        postAjax('database_backup_ajax_delete', { database_backup_file: file, _wpnonce: getNonce() }, function (response) {
            // highlight-end
            $('#database-backup-spinner').hide();

            // Verificamos a propriedade 'success' (true/false) que o PHP envia.
            if (response.success) {
                // Se for sucesso, pegamos a mensagem de dentro do objeto 'data' e a exibimos.
                const successMessage = response.data.message || 'File Removed!';
                showToast(successMessage, 'ok'); // Usamos a mensagem do PHP no toast.
                setTimeout(() => location.reload(), 3000); // 3 segundos é suficiente para ler o toast.
            } else {
                // Se for um erro ('success' é false), também pegamos a mensagem e a exibimos.
                const errorMessage = response.data.message || 'Unknow Error!';
                console.log('Error response from server:', response); // Mantemos o log para depuração.
                alert('Fail: ' + errorMessage); // Exibimos a mensagem de erro específica do PHP.
            }
        }, function (req, status, err) {
            // Esta função de erro agora só será chamada para falhas de rede/servidor.
            handleAjaxError(req, status, err, 'Server Comunication Error.');
        });
    });

    // Handle download backup action
    $(document).on('click', '#database_backup_download', function (event) {
        event.preventDefault();
        event.stopPropagation();

        $(this).prop('disabled', true);
        const file = getFileNameFromRow(this);

        $('#database-backup-help-run').hide();
        $('#database_backup_download').removeAttr('href');

        const data = {
            action: 'database_backup_ajax_download',
            database_backup_file: file,
            _wpnonce: getNonce()
        };

        let form = '<form id="download-now-form" class="NOThidden" method="POST" action="' + ajaxurl + '" target="_blank">';
        Object.keys(data).forEach(function (key) {
            form += '<input type="hidden" name="' + key + '" value="' + data[key] + '" />';
        });
        form += '</form>';

        $('body').append(form);
        $('#download-now-form').submit().remove();
    });

    // Handle zip backup action
    $(document).on('click', '#database_backup_zip', function (event) {
        if (event.isDefaultPrevented()) return;
        event.stopPropagation();
        event.preventDefault();

        if (!confirm("Please, don't close the browser or go away until the job completes.")) {
            return;
        }

        const $btn = $(this);
        $btn.hide();

        const currentRow = $btn.closest("tr");
        const database_backup_file = currentRow.find("td:eq(1)").text();

        $('#database-backup-spinner').show();
        $('#database-backup-help-run').hide();

        $.ajax({
            url: ajaxurl,
            method: 'POST',
            data: {
                action: 'database_backup_ajax_zipfile',
                database_backup_file: database_backup_file,
                _wpnonce: getNonce(),
            },
            // Este bloco de 'success' deve ser usado em TODAS as suas chamadas AJAX de compressão.

            success: function (response) {
                $('#database-backup-spinner').hide();
                //console.log('Server response:', response); // Excelente para depuração!

                // Verificamos a propriedade booleana 'success'
                if (response.success) {

                    // SUCESSO: Agora, verificamos o que realmente aconteceu usando nosso sinalizador
                    // Nossos dados estão dentro do objeto 'response.data'
                    if (response.data.compressed) {

                        // CASO A: A compressão realmente ocorreu.
                        showToast(response.data.message || 'File Compressed Successfully!', 'ok');
                        setTimeout(() => location.reload(), 2000); // Recarrega para mostrar a mudança

                    } else {

                        // CASO B: A operação foi um sucesso, mas a compressão foi pulada (configuração desativada).
                        // Isto resolve o seu problema do toast indevido!
                        showToast(response.data.message || 'Action successful, no compression needed.', 'info');
                        // Não fazemos mais nada, o trabalho terminou.
                        setTimeout(() => location.reload(), 3000);

                    }

                } else {
                    // ERRO: A propriedade 'success' é false. O PHP enviou wp_send_json_error.
                    const errorMessage = response.data.message || 'An unknown error occurred during compression.';
                    alert('Error: ' + errorMessage);
                    location.reload(); // Recarrega para resetar o estado
                }
            },
            error: function (request, status, error) {
                // Esta parte para erros de comunicação (servidor offline, etc.) está boa.
                $('#database-backup-spinner').hide();
                console.log(request.responseText);
                console.log(status);
                console.log(error);
                alert('Communication error with the server.');
            }

        });
    });

});
