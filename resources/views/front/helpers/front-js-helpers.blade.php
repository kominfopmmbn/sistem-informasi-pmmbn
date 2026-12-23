{{-- Utilitas JS front: tambahkan method ke window.FrontHelpers. Jika butuh pustaka, panggil setelah script dependensi di layout. --}}
<script>
    (function () {
        window.FrontHelpers = window.FrontHelpers || {};

        // Potong string untuk kartu ringkas; ellipsis hanya jika melebihi maxLength
        FrontHelpers.truncate = function (text, maxLength, ifNull = "") {
            if (text == null || text === "") {
                return ifNull;
            }
            const s = String(text);
            if (s.length <= maxLength) {
                return s;
            }
            return s.slice(0, maxLength) + "…";
        };
    })();
</script>
