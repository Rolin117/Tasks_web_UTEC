(function () {
    const nav = document.querySelector('.navegacion');
    if (!nav) return;

    const lista = nav.querySelector('ul');
    const logoutLink = nav.querySelector('a[href="logout.php"]');

    function crearEnlace(href, texto, extraClass) {
        const a = document.createElement('a');
        a.href = href;
        a.textContent = texto;
        if (extraClass) a.className = extraClass;

        if (lista) {
            const li = document.createElement('li');
            li.appendChild(a);
            return li;
        }
        return a;
    }

    function insertarAntesDeLogout(elemento) {
        if (lista) {
            const logoutItem = logoutLink ? logoutLink.closest('li') : null;
            if (logoutItem) {
                lista.insertBefore(elemento, logoutItem);
            } else {
                lista.appendChild(elemento);
            }
        } else if (logoutLink) {
            nav.insertBefore(elemento, logoutLink);
        } else {
            nav.appendChild(elemento);
        }
    }

    fetch('helpers/session_info.php', { credentials: 'same-origin' })
        .then(function (res) {
            if (!res.ok) throw new Error('Error consultando sesión');
            return res.json();
        })
        .then(function (data) {
            if (!data.loggedIn) {
                if (logoutLink) {
                    logoutLink.href = 'login.php';
                    logoutLink.textContent = 'Iniciar Sesión';
                }
                return;
            }

            if (!nav.querySelector('a[href="formulario_tarea.php"]')) {
                insertarAntesDeLogout(crearEnlace('formulario_tarea.php', 'Panel'));
            }

            if (data.rol === 'admin' && !nav.querySelector('a[href="usuarios.php"]')) {
                insertarAntesDeLogout(crearEnlace('usuarios.php', 'Admin Usuarios'));
            }
        })
        .catch(function () {
            // Si falla la consulta de sesión, mantener la navegación base.
        });
})();
