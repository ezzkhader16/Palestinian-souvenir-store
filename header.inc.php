<header>
    <h1>Holy Land Sun</h1>
    <p>Welcome to Holy Land Sun, a small Palestinian gift shop sharing handmade treasures from Sebastya and Nablus.</p>
    <img src="images/logo.png" alt="Holy Land Sun Store Logo" width="80" height="80">
    <address>
        Sebastya, Nablus, Palestine<br>
        Phone: 0597057113<br>
        Email: ezzkhader16@gmail.com
    </address>
    <nav>
        <ul>
            <?php foreach ($headerNavItems as $navItem) { ?>
                <li><a href="<?php echo htmlspecialchars($navItem['href'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($navItem['label'], ENT_QUOTES, 'UTF-8'); ?></a></li>
            <?php } ?>
        </ul>
    </nav>
    <?php if ($headerUserInfo !== '') { ?><p><?php echo $headerUserInfo; ?></p><?php } ?>
</header>
