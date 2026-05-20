<?php defined('_JEXEC') or die; ?>
<style>
.phoca-exporter{max-width:850px;margin:20px auto;font-family:sans-serif}
.phoca-card{background:#fff;border:1px solid #ddd;border-radius:6px;padding:20px;margin-bottom:20px}
.phoca-card h3{margin:0 0 15px;color:#333;border-bottom:2px solid #2196F3;padding-bottom:8px}
.phoca-stats{display:grid;grid-template-columns:repeat(3,1fr);gap:15px;margin-bottom:20px}
.phoca-stat{background:#f5f9ff;border:1px solid #c3d8f5;border-radius:6px;padding:15px;text-align:center}
.phoca-stat .number{font-size:2em;font-weight:bold;color:#2196F3}
.phoca-stat .label{color:#666;font-size:.9em}
.phoca-progress-wrap{margin:15px 0}
.phoca-progress-bar{background:#e0e0e0;border-radius:20px;height:24px;overflow:hidden;position:relative}
.phoca-progress-bar .fill{height:100%;background:linear-gradient(90deg,#1976D2,#42A5F5);border-radius:20px;transition:width .4s;display:flex;align-items:center;justify-content:flex-end;padding-right:8px}
.phoca-progress-bar .fill span{color:#fff;font-size:.75em;font-weight:bold}
.phoca-progress-bar.indeterminate .fill{width:40%!important;animation:slide 1.4s infinite ease-in-out;background:linear-gradient(90deg,#1976D2,#42A5F5,#1976D2)}
@keyframes slide{0%{margin-left:-40%}100%{margin-left:110%}}
.phoca-status-box{background:#f8f9fa;border:1px solid #dee2e6;border-radius:6px;padding:14px 18px;margin:12px 0;display:flex;align-items:center;gap:14px}
.phoca-status-box .spinner{width:22px;height:22px;border:3px solid #dee2e6;border-top-color:#2196F3;border-radius:50%;animation:spin .8s linear infinite;flex-shrink:0}
.phoca-status-box .status-info{flex:1}
.phoca-status-box .status-title{font-weight:bold;color:#333;margin-bottom:2px}
.phoca-status-box .status-sub{font-size:.85em;color:#666}
.phoca-status-box .elapsed{font-size:.82em;color:#999;white-space:nowrap}
@keyframes spin{to{transform:rotate(360deg)}}
.phoca-log{background:#1e1e1e;color:#ccc;padding:15px;border-radius:6px;height:220px;overflow-y:auto;font-family:monospace;font-size:.82em}
.phoca-log .ok{color:#4caf50}.phoca-log .error{color:#f44336}.phoca-log .info{color:#90caf9}.phoca-log .warn{color:#ff9800}
.btn{padding:10px 22px;border:none;border-radius:4px;cursor:pointer;font-size:1em;margin-right:8px}
.btn-primary{background:#2196F3;color:#fff}.btn-success{background:#4caf50;color:#fff}
.btn-danger{background:#f44336;color:#fff}.btn-warning{background:#ff9800;color:#fff}
.btn-secondary{background:#607d8b;color:#fff}
.btn:disabled{opacity:.5;cursor:not-allowed}
.hidden{display:none}
.alert{padding:12px 16px;border-radius:4px;margin-bottom:15px}
.alert-warning{background:#fff8e1;border:1px solid #ffcc02;color:#7d5700}
.alert-success{background:#e8f5e9;border:1px solid #4caf50;color:#1b5e20}
.alert-error{background:#ffebee;border:1px solid #f44336;color:#b71c1c}
.alert-info{background:#e3f2fd;border:1px solid #2196F3;color:#0d47a1}
.diag-table{width:100%;border-collapse:collapse;margin-top:10px;font-size:.9em}
.diag-table th{background:#f0f0f0;padding:8px 12px;text-align:left;border:1px solid #ddd}
.diag-table td{padding:8px 12px;border:1px solid #ddd;font-family:monospace}
.diag-table tr:nth-child(even){background:#fafafa}
.badge{display:inline-block;padding:2px 8px;border-radius:3px;font-size:.8em;font-weight:bold}
.badge-ok{background:#e8f5e9;color:#2e7d32}.badge-warn{background:#fff3e0;color:#e65100}
.prefix-box{display:flex;align-items:center;gap:10px;margin-top:12px}
.prefix-box input{padding:8px 12px;border:1px solid #ddd;border-radius:4px;font-family:monospace;font-size:.95em;width:200px}
.prefix-badge{padding:4px 10px;border-radius:4px;font-size:.82em;font-weight:bold}
</style>

<div class="phoca-exporter">
    <h2>📦 Phoca Download Exporter</h2>

    <!-- CONFIGURACIÓN DE PREFIJO -->
    <div class="phoca-card">
        <h3>⚙️ Configuración de base de datos</h3>
        <p>Prefijo de tablas Joomla (por defecto se usa el prefijo actual del sitio).</p>
        <div class="prefix-box">
            <label><strong>Prefijo:</strong></label>
            <input type="text" id="prefix-input" placeholder="Ej: jos_ rmpea_ wp_" value="">
            <button class="btn btn-secondary" id="btn-save-prefix">💾 Aplicar</button>
            <span id="prefix-status"></span>
        </div>
        <p style="margin-top:8px;font-size:.85em;color:#888">
            Déjalo vacío para usar el prefijo del sitio actual. Cambia este valor solo si exportas para otro portal con prefijo diferente.
        </p>
    </div>

    <!-- DIAGNÓSTICO -->
    <div class="phoca-card">
        <h3>🔧 Diagnóstico de base de datos</h3>
        <button class="btn btn-warning" id="btn-diag">🔍 Ejecutar diagnóstico</button>
        <div id="diag-result" class="hidden" style="margin-top:15px"></div>
    </div>

    <!-- PASO 1: ANALIZAR -->
    <div class="phoca-card">
        <h3>Paso 1: Analizar datos</h3>
        <button class="btn btn-primary" id="btn-analyze">🔍 Analizar ahora</button>
    </div>

    <div class="phoca-card hidden" id="stats-card">
        <div class="phoca-stats">
            <div class="phoca-stat"><div class="number" id="stat-cats">0</div><div class="label">Categorías</div></div>
            <div class="phoca-stat"><div class="number" id="stat-files">0</div><div class="label">Archivos</div></div>
            <div class="phoca-stat"><div class="number" id="stat-chunks">0</div><div class="label">Bloques</div></div>
        </div>
        <div class="alert alert-info" style="margin-top:10px">
            <strong>Prefijo activo:</strong> <code id="stat-prefix"></code>
        </div>
    </div>

    <!-- PASO 2: EXPORTAR -->
    <div class="phoca-card hidden" id="step-export">
        <h3>Paso 2: Exportar</h3>
        <div class="alert alert-warning">⚠️ No cierres el navegador durante la exportación.</div>
        <button class="btn btn-primary" id="btn-export">🚀 Iniciar exportación</button>
        <div id="status-box" class="phoca-status-box hidden">
            <div class="spinner"></div>
            <div class="status-info">
                <div class="status-title" id="status-title">Procesando...</div>
                <div class="status-sub" id="status-sub"></div>
            </div>
            <div class="elapsed" id="elapsed-box"></div>
        </div>
        <div id="progress-wrap" class="phoca-progress-wrap hidden">
            <div class="phoca-progress-bar" id="progress-bar">
                <div class="fill" id="progress-fill" style="width:0%"><span id="progress-pct">0%</span></div>
            </div>
            <div class="phoca-progress-text" id="progress-text"></div>
        </div>
    </div>

    <div class="phoca-card hidden" id="log-card">
        <h3>📋 Registro</h3>
        <div class="phoca-log" id="log-output"></div>
    </div>

    <div class="phoca-card hidden" id="step-download">
        <h3>✅ Exportación completada</h3>
        <div class="alert alert-success" id="export-summary"></div>
        <a href="#" class="btn btn-success" id="btn-download" target="_blank">⬇️ Descargar ZIP</a>
        <button class="btn btn-danger" id="btn-reset">🔄 Nueva exportación</button>
    </div>
</div>

<script>
jQuery(document).ready(function($) {
    var tokenName = '<?php echo JSession::getFormToken(); ?>';
    var base = 'index.php?option=com_phocaexporter&format=raw&' + tokenName + '=1';
    var totalChunks = 0, chunkSize = 50, currentOffset = 0;
    var startTime = null, elapsedTimer = null;

    // ─── PREFIJO ──────────────────────────────────────────────────
    $('#btn-save-prefix').on('click', function() {
        var prefix = $('#prefix-input').val().trim();
        $.ajax({
            url: base + '&task=save_prefix&prefix=' + encodeURIComponent(prefix),
            type: 'POST', dataType: 'json',
            success: function(res) {
                if (res && res.success) {
                    $('#prefix-status').html('<span class="badge-ok badge">✓ Prefijo activo: ' + res.prefix + '</span>');
                } else {
                    $('#prefix-status').html('<span class="badge-warn badge">✗ Error</span>');
                }
            }
        });
    });

    // ─── DIAGNÓSTICO ──────────────────────────────────────────────
    $('#btn-diag').on('click', function() {
        $(this).prop('disabled', true).text('Analizando...');
        $.ajax({
            url: base + '&task=diagnose', type: 'POST', dataType: 'json',
            success: function(res) {
                if (!res || !res.success) {
                    $('#diag-result').removeClass('hidden').html('<div class="alert alert-error">✗ ' + (res ? res.error : 'Sin respuesta') + '</div>');
                    return;
                }
                var html = '<table class="diag-table"><tr><th>Dato</th><th>Valor</th><th>Estado</th></tr>'
                    + '<tr><td>Prefijo Joomla</td><td>' + res.prefix_joomla + '</td><td><span class="badge badge-ok">✓ OK</span></td></tr>'
                    + '<tr><td>Prefijo activo</td><td><strong>' + res.prefix + '</strong></td><td>' + (res.prefix_custom ? '<span class="badge badge-warn">Personalizado</span>' : '<span class="badge badge-ok">Por defecto</span>') + '</td></tr>';
                res.tablas.forEach(function(t) {
                    html += '<tr><td>' + t.esperada + '</td><td>' + t.real + '</td><td>' + (t.existe ? '<span class="badge badge-ok">✓ Existe</span>' : '<span class="badge badge-warn">✗ No encontrada</span>') + '</td></tr>';
                });
                html += '</table>';
                if (res.parent_distribucion && res.parent_distribucion.length) {
                    html += '<p style="margin-top:12px"><strong>Distribución por parent_id:</strong></p><table class="diag-table"><tr><th>parent_id</th><th>Total</th></tr>';
                    res.parent_distribucion.forEach(function(r) { html += '<tr><td>' + r.parent_id + '</td><td>' + r.total + '</td></tr>'; });
                    html += '</table>';
                }
                if (res.campos_archivos && res.campos_archivos.length) {
                    html += '<p style="margin-top:12px"><strong>Campos de tabla archivos:</strong></p><p style="font-family:monospace;font-size:.85em">' + res.campos_archivos.join(', ') + '</p>';
                }
                html += '<p style="margin-top:8px"><strong>Archivos con catid:</strong> ' + res.archivos_con_catid + ' &nbsp;|&nbsp; <strong>Sin catid:</strong> ' + res.archivos_sin_catid + '</p>';
                $('#diag-result').removeClass('hidden').html(html);
            },
            error: function(xhr) { $('#diag-result').removeClass('hidden').html('<div class="alert alert-error">✗ ' + xhr.responseText.substring(0,200) + '</div>'); },
            complete: function() { $('#btn-diag').prop('disabled', false).text('🔍 Ejecutar diagnóstico'); }
        });
    });

    // ─── ANALIZAR ─────────────────────────────────────────────────
    $('#btn-analyze').on('click', function() {
        $(this).prop('disabled', true).text('Analizando...');
        showCard('log-card');
        log('info', 'Analizando base de datos...');
        $.ajax({
            url: base + '&task=analyze', type: 'POST', dataType: 'json',
            success: function(res) {
                if (!res || !res.success) return showError(res ? res.error : 'Respuesta vacía');
                totalChunks = res.total_chunks; chunkSize = res.chunk_size;
                $('#stat-cats').text(res.total_categorias);
                $('#stat-files').text(res.total_archivos);
                $('#stat-chunks').text(res.total_chunks);
                $('#stat-prefix').text(res.prefix_activo);
                showCard('stats-card'); showCard('step-export');
                log('ok', 'Análisis: ' + res.total_categorias + ' categorías, ' + res.total_archivos + ' archivos. Prefijo: ' + res.prefix_activo);
            },
            error: function(xhr) { showError('Error: ' + xhr.responseText.substring(0,300)); },
            complete: function() { $('#btn-analyze').prop('disabled', false).text('🔍 Analizar ahora'); }
        });
    });

    // ─── EXPORTAR ─────────────────────────────────────────────────
    $('#btn-export').on('click', function() {
        $(this).prop('disabled', true).text('Exportando...');
        currentOffset = 0; startTime = Date.now();
        showCard('log-card'); showCard('step-export');
        $('#status-box, #progress-wrap').removeClass('hidden');
        startElapsedTimer();
        setStatus('Procesando categorías', 'Bloque 1 de ' + totalChunks);
        processChunk();
    });

    // ─── FASE 1: CHUNKS DE CATEGORÍAS ────────────────────────
    function processChunk() {
        var bloque = Math.floor(currentOffset / chunkSize) + 1;
        setStatus('Procesando categorías y copiando archivos', 'Bloque ' + bloque + ' de ' + totalChunks);
        $.ajax({
            url: base + '&task=process_chunk&offset=' + currentOffset, type: 'POST', dataType: 'json',
            success: function(res) {
                if (!res || !res.success) return showError(res ? res.error : 'Respuesta vacía');
                if (res.done) {
                    log('ok', '✓ Categorías exportadas. Generando ZIP...');
                    setProgress(88, 'Generando ZIP...');
                    setStatus('Generando ZIP', 'Solo contiene el JSON — los archivos se descargan desde WP');
                    $('#progress-bar').addClass('indeterminate');
                    buildZip(); return;
                }
                currentOffset = res.next_offset;
                var pct = Math.round((Math.floor(currentOffset / chunkSize) / totalChunks) * 85);
                setProgress(pct, 'Bloque ' + Math.floor(currentOffset / chunkSize) + ' de ' + totalChunks);
                log('ok', '✓ Bloque ' + Math.floor(currentOffset / chunkSize) + '/' + totalChunks + ' — ' + res.categorias_procesadas + ' categorías');
                setTimeout(processChunk, 200);
            },
            error: function(xhr) { showError('Error bloque ' + bloque + ': ' + xhr.responseText.substring(0,200)); }
        });
    }

    // ─── GENERAR ZIP ──────────────────────────────────────────
    function buildZip() {
        $.ajax({
            url: base + '&task=build_zip', type: 'POST', dataType: 'json', timeout: 600000,
            success: function(res) {
                if (!res || !res.success) return showError(res ? res.error : 'Error ZIP');
                $('#progress-bar').removeClass('indeterminate');
                setProgress(100, 'ZIP listo'); stopElapsedTimer();
                setStatus('✅ Completado', res.zip_size + ' — ' + res.total_categorias + ' categorías, ' + res.total_archivos + ' archivos');
                $('#status-box .spinner').css({'border-top-color':'#4caf50','animation':'none'});
                log('ok', '✅ ZIP: ' + res.total_categorias + ' categorías, ' + res.total_archivos + ' archivos (' + res.zip_size + ')');
                $('#export-summary').html('✅ <strong>' + res.total_categorias + '</strong> categorías y <strong>' + res.total_archivos + '</strong> archivos (' + res.zip_size + '). Tiempo: ' + formatElapsed(Date.now() - startTime));
                $('#btn-download').attr('href', res.zip_url).attr('download', res.zip_name);
                showCard('step-download');
            },
            error: function(xhr, st) { showError(st === 'timeout' ? 'Timeout generando ZIP' : xhr.responseText.substring(0,200)); }
        });
    }

    $('#btn-reset').on('click', function() { $.ajax({url:base+'&task=clear_session',type:'POST',complete:function(){location.reload();}}); });

    function setProgress(pct, text) { $('#progress-fill').css('width',pct+'%'); $('#progress-pct').text(pct+'%'); $('#progress-text').text(text); }
    function setStatus(t, s) { $('#status-title').text(t); $('#status-sub').text(s); }
    function startElapsedTimer() { elapsedTimer = setInterval(function() { $('#elapsed-box').text(formatElapsed(Date.now()-startTime)); }, 1000); }
    function stopElapsedTimer() { clearInterval(elapsedTimer); }
    function formatElapsed(ms) { var s=Math.floor(ms/1000),m=Math.floor(s/60); return m>0?m+'m '+(s%60)+'s':s+'s'; }
    function log(type, msg) { var t=new Date().toLocaleTimeString(); $('#log-output').append('<div class="'+type+'">['+t+'] '+msg+'</div>').scrollTop(99999); }
    function showCard(id) { $('#'+id).removeClass('hidden'); }
    function showError(msg) { log('error','✗ '+msg); stopElapsedTimer(); setStatus('❌ Error',msg.substring(0,80)); $('#status-box .spinner').css({'border-top-color':'#f44336','animation':'none'}); }
});
</script>
