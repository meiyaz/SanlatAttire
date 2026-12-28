// Product page: grey out colours that are sold out in the chosen size.
(function () {
    var form = document.querySelector('.ask');
    if (!form) return;
    var left = JSON.parse(form.dataset.left);
    var sizes = form.querySelectorAll('[name=size]');
    var colours = form.querySelectorAll('[name=colour]');
    var swatch = document.querySelector('.item-pic .knit');

    function chosen(list) {
        for (var i = 0; i < list.length; i++) if (list[i].checked) return list[i];
        return null;
    }
    function refresh() {
        var s = chosen(sizes);
        colours.forEach(function (c) {
            var ok = !s || (left[s.value] && left[s.value][c.value] > 0);
            c.disabled = !ok;
            if (!ok) c.checked = false;
        });
        var c = chosen(colours);
        if (swatch && c) {
            swatch.style.backgroundColor = c.dataset.dye;
            var n = parseInt(c.dataset.dye.slice(1), 16);
            var light = (n >> 16) * 0.3 + ((n >> 8) & 255) * 0.59 + (n & 255) * 0.11 > 150;
            swatch.classList.toggle('knit-light', light);
        }
    }
    form.addEventListener('change', refresh);
    refresh();
})();
