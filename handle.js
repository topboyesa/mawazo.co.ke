// Shows people what their handle will be while they type their username: "margot Robbie" -> @margotRobbie.
// It follows exactly the same rules as make_handle() in handle.php, which has the final say on the server.
(function () {
    var special = { "ß": "ss", "æ": "ae", "Æ": "Ae", "œ": "oe", "Œ": "Oe", "ø": "o", "Ø": "O", "đ": "d", "Đ": "D", "ł": "l", "Ł": "L" };

    function makeHandle(input) {
        input = input.trim();
        if (/^[A-Za-z0-9_]{3,30}$/.test(input)) return input;   // already a valid handle: leave it as typed
        var s = input.replace(/[ßæÆœŒøØđĐłŁ]/g, function (c) { return special[c]; });
        s = s.normalize("NFD").replace(/[\u0300-\u036f]/g, "");   // é becomes e
        var parts = s.split(/[^A-Za-z0-9_]+/).filter(Boolean);
        return parts.join("");   // the person's own capital letters stay exactly as they typed them
    }

    document.querySelectorAll("input[data-handle]").forEach(function (input) {
        var out = document.getElementById(input.getAttribute("data-handle"));
        if (!out) return;

        function update() {
            out.textContent = "";
            if (!input.value.trim()) return;
            var handle = makeHandle(input.value);
            if (handle.length < 3 || handle.length > 30) {
                out.textContent = "A handle needs 3 to 30 letters or numbers.";
                return;
            }
            var strong = document.createElement("strong");
            strong.textContent = "@" + handle;
            out.appendChild(document.createTextNode("Your handle will be "));
            out.appendChild(strong);
        }

        input.addEventListener("input", update);
        update();
    });
})();
