# 🍽️ Point of Sales (POS) & Self-Ordering System

Repositori ini memuat arsitektur logika dan *controller* utama dari sistem **Point of Sales (POS)** terintegrasi yang dirancang khusus untuk industri *Food & Beverage* (Restoran & Kafe). Sistem ini mengutamakan kecepatan transaksi kasir dan efisiensi pemesanan pelanggan secara mandiri.

## ✨ Fitur Utama
- **Self-Ordering System:** Modul pemesanan mandiri dari meja pelanggan (mirip dengan sistem F&B modern) yang terintegrasi langsung dengan antrean dapur dan kasir.
- **Order Management:** Logika pemrosesan pesanan yang cepat dan akurat, meminimalkan waktu tunggu dan antrean panjang, support barcode order di meja pelanggan, terdapat include struk dan PPN.
- **Raw Material Inventory Tracking:** Memantau ketersediaan bahan baku secara *real-time* untuk mengoptimalkan *food cost* dan mencegah kehabisan stok.
- **Cashier Dashboard:** Antarmuka transaksi yang dioptimalkan untuk kecepatan pelayanan di area kasir.
- **Table Management:** Dapat menambah meja sesuai kebutuhan

## 🛠️ Tech Stack & Architecture
- **Framework:** Laravel
- **Backend:** PHP
- **Database:** MySQL 

## 🚀 Highlights Pengembangan
- Mengintegrasikan alur data *real-time* antara antarmuka pelanggan (*self-ordering*) dengan terminal operasional (kasir & dapur).
- Merancang relasi *database* yang efisien untuk menangani sinkronisasi stok bahan baku secara otomatis setiap kali transaksi berhasil diproses.

---


---
*Dikembangkan oleh [Indrianto Adi Setiawan](https://github.com/indriantoadi) - Solusi Digitalisasi Operasional F&B.*
