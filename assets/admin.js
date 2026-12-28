(function () {
    var $ = function (s, r) { return (r || document).querySelector(s); };
    var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };

    // print button on the bill
    var print = $('[data-print]');
    if (print) print.addEventListener('click', function () { window.print(); });

    // "put back in stock" only matters for returned and cancelled orders
    var status = $('[data-status]');
    if (status) status.addEventListener('change', function () {
        $('[data-back]').hidden = ['returned', 'cancelled'].indexOf(status.value) < 0;
    });

    // another colour line in the stock table
    var addLine = $('[data-add-line]');
    if (addLine) addLine.addEventListener('click', function () {
        var body = $('.matrix tbody');
        var row = body.lastElementChild.cloneNode(true);
        var n = body.children.length;
        $$('input', row).forEach(function (i) {
            if (i.type === 'hidden') { i.remove(); return; }
            i.name = i.name.replace(/\[\d+\]/, '[' + n + ']');
            i.value = '';
            i.readOnly = false;
        });
        body.appendChild(row);
        $('input', row).focus();
    });

    // new order: running total, price fill-in, known customers
    var form = $('[data-order]');
    if (!form) return;
    var lines = $('[data-lines]', form);
    var num = function (el) { return parseFloat(String(el.value).replace(/[,₹\s]/g, '')) || 0; };

    function total() {
        var t = 0;
        $$('.line', lines).forEach(function (l) {
            if ($('select', l).value) t += num($('[name="qty[]"]', l)) * num($('[name="price[]"]', l));
        });
        t = t - num(form.discount) + num(form.shipping);
        $('[data-total]').textContent = '₹' + t.toLocaleString('en-IN', { minimumFractionDigits: t % 1 ? 2 : 0, maximumFractionDigits: 2 });
    }
    lines.addEventListener('change', function (ev) {
        if (ev.target.name === 'item[]') {
            var o = ev.target.selectedOptions[0];
            $('[name="price[]"]', ev.target.closest('.line')).value = o && o.dataset.price || '';
        }
        total();
    });
    form.addEventListener('input', total);
    $('[data-more]').addEventListener('click', function () {
        var l = lines.lastElementChild.cloneNode(true);
        $('select', l).selectedIndex = 0;
        $('[name="qty[]"]', l).value = 1;
        $('[name="price[]"]', l).value = '';
        lines.appendChild(l);
        $('select', l).focus();
    });
    lines.addEventListener('click', function (ev) {
        if (ev.target.hasAttribute('data-drop-line') && lines.children.length > 1) {
            ev.target.closest('.line').remove();
            total();
        }
    });
    $('[data-lookup]').addEventListener('change', function (ev) {
        var body = new URLSearchParams({ phone: ev.target.value, csrf: form.csrf.value });
        fetch('lookup.php', { method: 'POST', body: body }).then(function (r) { return r.json(); }).then(function (c) {
            var note = $('[data-lookup-note]');
            note.hidden = !c.name;
            if (!c.name) return;
            ['name', 'address', 'city', 'pincode'].forEach(function (k) { if (!form[k].value && c[k]) form[k].value = c[k]; });
            note.textContent = c.name + ' has ordered before.' + (c.usual_size ? ' Usual size: ' + c.usual_size + '.' : '');
        }).catch(function () {});
    });
    total();
})();
