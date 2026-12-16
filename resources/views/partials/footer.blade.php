{{-- Simpan sebagai: resources/views/partials/footer.blade.php --}}
<footer class="footer-app">
    PUSKOMDATIN &#64;{{ date('Y') }}
</footer>

<style>
    /* Footer kecil, menempel di dasar halaman */
    main.konten{display:flex;flex-direction:column;min-height:100vh;box-sizing:border-box}
    .footer-app{
        margin-top:auto;padding:12px 16px 8px;text-align:center;
        font-size:11.5px;line-height:1.2;letter-spacing:.3px;color:#8a96a6;
    }
</style>