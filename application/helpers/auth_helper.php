<?php
defined('BASEPATH') OR exit('No direct script access allowed');

if (!function_exists('auth_user')) {
    /** Ambil data user aktif pada tab/konteks role saat ini (atau satu field tertentu). */
    function auth_user($field = NULL)
    {
        $CI =& get_instance();
        return $field === NULL
            ? $CI->auth_session->user()
            : $CI->auth_session->field($field);
    }
}

if (!function_exists('is_admin')) {
    /** Cek apakah tab/konteks role saat ini adalah admin. */
    function is_admin()
    {
        $CI =& get_instance();
        return $CI->auth_session->is_admin();
    }
}

if (!function_exists('is_petugas')) {
    /** Cek apakah tab/konteks role saat ini adalah petugas. */
    function is_petugas()
    {
        $CI =& get_instance();
        return $CI->auth_session->is_petugas();
    }
}

if (!function_exists('is_kelurahan')) {
    /** Cek apakah tab/konteks role saat ini adalah kelurahan. */
    function is_kelurahan()
    {
        $CI =& get_instance();
        return $CI->auth_session->is_kelurahan();
    }
}

if (!function_exists('role_route')) {
    /** Kembalikan relative route berprefix role (untuk form_open / redirect). */
    function role_route($path = '', $role = NULL)
    {
        $CI =& get_instance();
        return $CI->auth_session->route($path, $role);
    }
}

if (!function_exists('role_url')) {
    /** Kembalikan full URL berprefix role (untuk href / action). */
    function role_url($path = '', $role = NULL)
    {
        $CI =& get_instance();
        return $CI->auth_session->url($path, $role);
    }
}

if (!function_exists('role_flash')) {
    /** Ambil flashdata yang terisolasi untuk role aktif pada tab ini. */
    function role_flash($type)
    {
        $CI =& get_instance();
        return $CI->auth_session->get_flash($type);
    }
}

