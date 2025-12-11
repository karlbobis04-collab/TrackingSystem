<?php

function get_language_direction(): string
{
    return isset($_SESSION['language']) && $_SESSION['language'] === 'arabic' ? 'rtl' : 'ltr';
}
