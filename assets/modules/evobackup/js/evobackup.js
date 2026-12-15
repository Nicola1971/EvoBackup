/* EvoBackup 2.0.0 */
jQuery(function ($) {
    var busy = false;
    var spinner = '<span class="spinner"><i class="fa fa-spinner fa-spin"></i></span> ';

    $(document).on('click', '[data-opcode]', function (e) {
        e.preventDefault();
        if (busy) {
            return false;
        }
        var $a = $(this);
        var msg = $a.attr('data-confirm');
        if (msg && !window.confirm(msg)) {
            return false;
        }
        var form = document.getElementById('evbForm');
        form.opcode.value = $a.attr('data-opcode');
        form.filename.value = $a.attr('data-file') || '';
        busy = true;
        var text = (typeof evbProcessing === 'string') ? evbProcessing : '';
        if ($a.hasClass('btn-load')) {
            $a.html(spinner + $('<span>').text(text).html());
        }
        $('.message').html('<div class="alert alert-progress">' + spinner + $('<span>').text(text).html() + '</div>');
        form.submit();
        return false;
    });

    $('#zipbackup').stupidtable();
    $('#sqlbackup').stupidtable();

    // presets
    $('#checkAllAssets').on('click', function () {
        $(':checkbox.checkAssets').prop('checked', this.checked);
    });
    $('#checkAllBackup').on('click', function () {
        $(':checkbox.checkAll').prop('checked', this.checked);
        $(':checkbox.UncheckFull').prop('checked', false);
        $(':checkbox.checkAssets').prop('checked', false);
    });
    $('#checkReqBackup').on('click', function () {
        $(':checkbox.checkReq').prop('checked', this.checked);
        $(':checkbox.UncheckReq').prop('checked', false);
    });
    $('#checkMinBackup').on('click', function () {
        $(':checkbox.checkMin').prop('checked', this.checked);
        $(':checkbox.UncheckMin').prop('checked', false);
    });

    // help
    $('.evobackup-help').on('click', function (e) { e.preventDefault(); $('#evobackup-info').toggle(400); });
    $('.archivebackup-help').on('click', function (e) { e.preventDefault(); $('#archivebackup-info').toggle(400); });
    $('.sqlbackup-help').on('click', function (e) { e.preventDefault(); $('#sqlbackup-info').toggle(400); });
    $('.all-help').on('click', function (e) {
        e.preventDefault();
        $('#evobackup-info, #archivebackup-info, #sqlbackup-info').toggle(400);
    });
});

/* Theme mode of the manager changed while the module is open (Evo 1.4: MODX_themeMode, Evo 3: EVO_themeMode).
   The manager updates only its own frames: the module page follows the change through the storage event. */
(function () {
    var modes = ['', 'lightness', 'light', 'dark', 'darkness'];
    function applyThemeMode(value) {
        var i = parseInt(value, 10), k;
        if (!modes[i]) {
            return;
        }
        for (k = 1; k < modes.length; k++) {
            document.documentElement.classList.remove(modes[k]);
            document.body.classList.remove(modes[k]);
        }
        document.body.classList.add(modes[i]);
    }
    window.addEventListener('storage', function (e) {
        if (e.key === 'MODX_themeMode' || e.key === 'EVO_themeMode') {
            applyThemeMode(e.newValue);
        }
    });
})();
