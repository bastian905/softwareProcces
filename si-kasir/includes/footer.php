<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
    </div>
    <footer class="si-app-footer">
        <style>
            .si-app-footer {
                margin: 18px 0 32px;
                background: #0f172a;
                color: #cbd5e1;
                border-radius: 18px;
                padding: 16px 18px;
                text-align: center;
                box-shadow: 0 18px 48px rgba(15, 23, 42, 0.12);
                line-height: 1.7;
                font-size: 0.95rem;
            }

            .si-app-footer strong {
                color: #ffffff;
            }
        </style>
        <div>&copy; 2026 SI-KASIR</div>
        <div>Dibuat oleh <strong>Matthew Sebastian</strong> - 202301110072 - SI-KASIR 2026</div>
    </footer>
</div>