<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <link rel="icon" href="/favicon.ico" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Dashboard</title>

    <link rel="stylesheet" type="text/css" href="<?= assets('spa/dashboard_anl/loader.css') ?>" />

    <!-- <script type="module" crossorigin src="<= assets('spa/dashboard_anl/assets/index.d30506db.js') ?>"></script> -->
    <!-- <link rel="stylesheet" href="<= assets('spa/dashboard_anl/assets/index.4cf6ce57.css') ?>" /> -->
    
    <script type="module" crossorigin src="<?= assets('spa/dashboard_anl/assets/bundle.js?v=2910') ?>"></script>
    <link rel="stylesheet" href="<?= assets('spa/dashboard_anl/assets/bundle.css?v=2910') ?>" />
    
    <meta name="base_api" content="<?= URL::base("dashboard_anl_api")  ?>/" />
    <meta name="base_path" content="<?php echo URL::base() ?>dashboard_anl/" />
    <meta name="school" content="<?php echo URL::base() ?>" />
    <meta name="base_logout" content="<?php echo URL::base() ?>/" />
</head>

<body>
    <div id="app">
        <div id="loading-bg">
            <div class="loading-logo">
                <img width="90px" src="<?= Config::get('logo') ? URL::absolute(URL::base('assets/images/schools/' . Config::get('logo'))) : URL::absolute(URL::base('assets/images/logo.92874874.png')) ?>" alt="Logo" />
            </div>
            <div class="loading">
                <div class="effect-1 effects"></div>
                <div class="effect-2 effects"></div>
                <div class="effect-3 effects"></div>
            </div>
        </div>
    </div>

    <script>
        const loaderColor =
            localStorage.getItem("Vuexy-initial-loader-bg") || "#FFFFFF";
        const primaryColor =
            localStorage.getItem("Vuexy-initial-loader-color") || "#7367F0";

        if (loaderColor)
            document.documentElement.style.setProperty(
                "--initial-loader-bg",
                loaderColor
            );
        if (primaryColor)
            document.documentElement.style.setProperty(
                "--initial-loader-color",
                primaryColor
            );
    </script>
    
</body>

</html>