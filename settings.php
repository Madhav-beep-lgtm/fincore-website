<?php

/*
 * The homepage's one setting: the address of the app. Everything the homepage says, its contact
 * details and its packages are kept in the app on Platform → Website, and enquiries arrive there.
 */
return [
    'app_url' => getenv('FINCORE_APP_URL') ?: 'https://fincore.mbservices.com.np',
];
