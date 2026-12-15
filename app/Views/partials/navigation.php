<header>
    <a class="brand" href="/">Paperstore <small>Papeterie</small></a>
    <nav>
        <a href="/">Accueil</a>
        <?php if ($u): ?>
            <a href="/dashboard">Tableau de bord</a>
            <a href="/products">Produits</a>
            <a href="/orders">Commandes</a>
            <?php if ($staff): ?>
                <a href="/clients">Clients</a>
                <a href="/categories">Catégories</a>
                <a href="/suppliers">Fournisseurs</a>
                <a href="/purchases">Approvisionnements</a>
                <a href="/history">Journal</a>
            <?php endif; ?>
            <?php if ($u['role'] === 'admin'): ?>
                <a href="/accounts">Comptes</a>
                <a href="/settings">Paramètres</a>
            <?php endif; ?>
            <a href="/profile">Profil</a>
            <form action="/logout" method="post">
                <?= token($csrf) ?>
                <button class="secondary">Déconnexion</button>
            </form>
        <?php else: ?>
            <a href="/login">Connexion</a>
            <a href="/register">Inscription</a>
        <?php endif; ?>
    </nav>
</header>
