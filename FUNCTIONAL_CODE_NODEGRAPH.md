# Peta Graf Node Kode Fungsional PBL-SEFRAME (Functional Code Node Graph)

Dokumen ini memetakan seluruh **arsitektur dan alur kode fungsional** pada aplikasi **PBL-SEFRAME**, mencakup Backend (Laravel Routes, Controllers, Services, Models) dan Frontend (Live Photobooth WebRTC, Canvas Compositor, IndexedDB). 

Gunakan graf ini untuk menelusuri rantai pemanggilan kode (*call-chain*) tanpa perlu membaca ribuan baris file satu per satu.

---

## 1. Peta Global Arsitektur Sistem (Global Domain Overview)

Sistem PBL-SEFRAME terbagi menjadi **5 Domain Fungsional Utama** yang saling terhubung:

```mermaid
flowchart TD
    GuestUser["👤 Pengguna / Tamu / Kreator"] --> WebRoutes["🌐 routes/web.php (Traffic Router)"]

    subgraph D1 ["Domain 1: Autentikasi & Onboarding"]
        WebRoutes --> AuthCtrl["Auth & OAuth Controllers"]
        AuthCtrl --> RegSvc["RegisterService & TrialTokenGrant"]
        RegSvc --> UserWallet["User & Default Wallet (0/Bonus)"]
    end

    subgraph D2 ["Domain 2: Creator Frame Studio & Katalog"]
        WebRoutes --> FrameCtrl["Creator/FrameController & FrameCatalogController"]
        FrameCtrl --> FrameSvc["FrameService & FrameFilterService"]
        FrameSvc --> FrameModel[("Tabel: frames & storage")]
    end

    subgraph D3 ["Domain 3: Live Bilik Photobooth (Core Engine)"]
        WebRoutes --> SessionCtrl["User/PhotoSessionController & SessionSignalController"]
        SessionCtrl --> RoomRoster["RoomRoster (Presence & Capacity)"]
        SessionCtrl --> LiveEngine["Frontend Real-time Engine (show.blade.php)"]
        LiveEngine --> WebRTC["WebRTC Mesh & Polling Signals"]
        LiveEngine --> CanvasEngine["Canvas Compositor & HD Capture"]
        LiveEngine --> IDBVault["IndexedDB Local Vault (24 Jam)"]
    end

    subgraph D4 ["Domain 4: Token Wallet & Midtrans Payment"]
        WebRoutes --> TopupCtrl["User/TopupController & MidtransWebhook"]
        TopupCtrl --> TopupSvc["TopupService & TopupCreditService"]
        TopupSvc --> Midtrans["MidtransClient (Snap API)"]
        TopupSvc --> PromoRate["RateService & PromotionService"]
        TopupSvc --> Ledger[("Wallets, Ledgers & TokenLots")]
    end

    subgraph D5 ["Domain 5: Super Admin Governance & Maker-Checker"]
        WebRoutes --> AdminCtrl["Admin Controllers (Rates, Promo, Topup, Users)"]
        AdminCtrl --> AuditLog["AuditLogger (Maker-Checker Validation)"]
        AdminCtrl --> SysConfig[("PaymentSettings & System Audits")]
    end

    %% Hubungan antar domain
    UserWallet -.-> SessionCtrl
    FrameModel -.-> SessionCtrl
    LiveEngine -- "Bayar Sesi (payWithTokens)" --> TopupSvc
    PromoRate -.-> TopupCtrl
```

---

## 2. Domain 3: Live Photobooth Bilik Foto (End-to-End Node Graph)

Ini adalah modul paling kritikal dalam aplikasi yang menghubungkan backend Laravel dengan engine frontend browser real-time.

### A. Rantai Alur Backend Bilik Foto

```mermaid
flowchart LR
    RouteJoin["GET /room/{code}\nPOST /user/sessions"] --> PSC_Store["PhotoSessionController@store\nPhotoSessionController@joinByCode"]
    PSC_Store --> RoomRoster["RoomRoster::capacity()\nRoomRoster::occupy()"]
    PSC_Store --> PS_Model[("PhotoSession (Model)\nstatus: waiting/ready")]

    RouteShow["GET /user/sessions/{uuid}"] --> PSC_Show["PhotoSessionController@show"]
    PSC_Show --> ViewShow["view('user.sessions.show')"]

    RouteState["GET /sessions/{uuid}/state"] --> PSC_State["PhotoSessionController@state"]
    PSC_State --> RoomSync["Sync JSON: peers, host, slots, timer, current_take"]

    RouteClaim["POST /sessions/{uuid}/claim-slot"] --> PSC_Claim["PhotoSessionController@claimSlot"]
    PSC_Claim --> DB_Slot["Update slot_assignments di PhotoSession"]

    RouteSignals["GET|POST /sessions/{uuid}/signals"] --> SSC["SessionSignalController@poll\nSessionSignalController@send"]
    SSC --> SigTable[("Tabel: session_signals\n(offer, answer, ice-candidate)")]

    RoutePay["POST /sessions/{uuid}/pay"] --> PSC_Pay["PhotoSessionController@payWithTokens"]
    PSC_Pay --> TopupCred["TopupCreditService::spend()"]
    TopupCred --> DeductWallet["Wallet: deduksi token\nLedgerEntry: catat transaksi"]
    PSC_Pay --> UnlockState["PhotoSession: is_paid = true\nstatus: completed"]

    RoutePhotos["POST /sessions/{uuid}/photos"] --> PSC_Photo["PhotoSessionController@uploadPhoto"]
    PSC_Photo --> SaveDisk["Storage: public/sessions/{uuid}/...\nSessionPhoto::create()"]
```

### B. Rantai Alur Frontend Engine (`show.blade.php` ~ 3.500 Baris JS)

```mermaid
flowchart TD
    Init["🚀 DOMContentLoaded"] --> StartCam["startLocalCamera()"]
    Init --> StartCall["startLiveCall()"]
    Init --> InitIDB["initIndexedDbVault()"]
    Init --> InitTimer["initTimerLoop()"]
    Init --> RoomSync["initRoomSyncPolling()"]

    subgraph MediaGroup ["Media & Perangkat (WebRTC)"]
        StartCam --> BindSlot["bindLocalCameraToMySlot()"]
        BindSlot --> UpdCamUI["updateCameraUI(isLive)"]
        BindSlot --> UpdMicUI["updateVoiceUI(isLive)"]
        StartCall --> PollRTC["pollRtcSignals()"]
        PollRTC --> Reconcile["reconcileRtcPeers()"]
        Reconcile --> CreatePeer["createRtcPeer() & makeRtcOffer()"]
    end

    subgraph SlotGroup ["Slot & Posisi Peserta"]
        UserPick["User klik slot"] --> SelectSlot["selectAndClaimSlot(num)"]
        SelectSlot --> ClaimMe["claimSlotForMe()"]
        ClaimMe --> SwapMedia["swapSlotLocalMedia()"]
        ClaimMe --> PostClaim["POST /user/sessions/{uuid}/claim-slot"]
        ClaimMe --> BC_Claim["BroadcastChannel: 'SLOT_CLAIMED'"]
    end

    subgraph CaptureGroup ["Pipeline Pemotretan (Local-First HD)"]
        HostShutter["handleHostShutterClick()"] --> ShutterSig["BroadcastChannel: 'SHUTTER_TRIGGER' & POST /start"]
        ShutterSig --> Countdown["triggerCountdownAndCapture(fireAtMs)"]
        Countdown --> Flash["executeFlashAndCapture()"]
        Flash --> Sound["playShutterSound()"]
        Flash --> LocalShot["captureVideoFrameToSlot(mySlot)"]
        Flash --> RemoteShot["captureRemoteBoxPreviewToSlot(otherSlot)"]

        LocalShot --> IDBSave["saveHdToLocalIndexedDb()"]
        IDBSave --> LocalCount["updateLocalVaultCounter() (24 Jam Simpan)"]
        LocalShot --> LoadSlot["loadPhotoIntoSlot()"]
        LoadSlot --> CanvasComp["renderComposite()"]
    end

    subgraph CanvasGroup ["Canvas Compositor & Rendering"]
        CanvasComp --> DrawOverlay["drawFrameOverlay() (PNG Bingkai)"]
        CanvasComp --> DrawSlots["drawSlotPhotos()"]
        DrawSlots --> ApplyFilter["applyFilterToCtx() (Sepia, B&W, Warm, dll)"]
        DrawSlots --> Cover["drawImageCover() (Hitung Rasio Foto)"]
    end

    subgraph PaymentGroup ["Penyelesaian Sesi & Upload HD"]
        TimerEnd["Waktu Habis / Tombol Selesai"] --> FinishShoot["finishShootingAndOpenPayment()"]
        FinishShoot --> ModalPay["openPaymentModal()"]
        ModalPay --> ProcessPay["processTokenPayment()"]
        ProcessPay --> ApiPay["POST /user/sessions/{uuid}/pay"]
        ApiPay --> UnlockUI["unlockPaidUiState() (Watermark Hilang)"]
        ProcessPay --> UploadAll["collectAndUploadLocalHdPhotosToServer()"]
        UploadAll --> ReadIDB["Ambil Frame HD dari IndexedDB"]
        ReadIDB --> ApiUpload["POST /user/sessions/{uuid}/photos (Batch Upload HD)"]
        UploadAll --> DlReady["downloadCompositeImage() / Selesai (7 Hari di Galeri)"]
    end

    RoomSync -.-> SlotGroup
    RoomSync -.-> CaptureGroup
    RoomSync -.-> PaymentGroup
```

---

## 3. Domain 4: Token Wallet & Midtrans Payment Gateway

Memetakan bagaimana uang rupiah ditukar menjadi token, divalidasi dengan signature Midtrans, dan didebit saat bilik foto selesai.

```mermaid
flowchart TD
    subgraph Client ["Client / User UI"]
        TopupUI["GET /topup (TopupController@index)"]
        InputNominal["User input IDR -> Request Quote"]
        PayMidtrans["Klik Bayar -> Buka Midtrans Snap Popup"]
    end

    subgraph QuoteFlow ["1. Estimasi Token & Promo (Quote)"]
        InputNominal --> POST_Quote["POST /topup/quote (TopupController@quote)"]
        POST_Quote --> TopupSvc_Q["TopupService::quote(user, amountIdr)"]
        TopupSvc_Q --> RateSvc["RateService::activeRate()"]
        TopupSvc_Q --> PromoSvc["PromotionService::selectBest()"]
        TopupSvc_Q --> TokenConv["TokenConverter::baseTokens() & capBonus()"]
        TopupSvc_Q --> SaveQuote[("Tabel: topup_quotes")]
        SaveQuote --> ReturnJSON["Return JSON: base_tokens, bonus_tokens, total_tokens"]
    end

    subgraph OrderFlow ["2. Pembuatan Order Snap"]
        PayMidtrans --> POST_Store["POST /topup (TopupController@store)"]
        POST_Store --> TopupSvc_Create["TopupService::createOrder()"]
        TopupSvc_Create --> MidtransSnap["MidtransClient::createSnapTransaction()"]
        MidtransSnap --> SnapToken["Midtrans Snap API -> Return snap_token"]
        TopupSvc_Create --> TopupRecord[("Tabel: topups\nstatus: pending")]
    end

    subgraph WebhookFlow ["3. Settlement & Kredit Token"]
        MidtransCallback["POST /midtrans/notification"] --> MidtransCtrl["MidtransNotificationController"]
        MidtransCtrl --> MidtransClient_Verify["MidtransClient::verifySignature()"]
        MidtransClient_Verify -- Valid --> TopupCred_Notif["TopupCreditService::processNotification()"]
        TopupCred_Notif --> TopupCred_Credit["TopupCreditService::credit(topup)"]

        TopupCred_Credit --> WalletUpd["Tabel: wallets (Saldo bertambah)"]
        TopupCred_Credit --> LedgerEntry["Tabel: ledger_entries (Debit/Kredit record)"]
        TopupCred_Credit --> TokenLot["Tabel: token_lots (FIFO tracking per lot)"]
        TopupCred_Credit --> AuditLog["AuditLogger::log()"]
    end

    ReturnJSON --> PayMidtrans
    SnapToken --> PayMidtrans
```

---

## 4. Domain 2: Creator Frame Studio & Katalog

Memetakan bagaimana kreator membuat template bingkai, mendefinisikan layout kotak foto, hingga frame muncul di katalog bilik foto.

```mermaid
flowchart LR
    subgraph CreatorUI ["Creator Frame Studio"]
        SelectRatio["GET /creator/frames/select-ratio"] --> PickRatio["Pilih Rasio: 2:3, 1:1, 9:16, Strip"]
        PickRatio --> CreateView["GET /creator/frames/create"]
        SubmitFrame["POST /creator/frames (StoreFrameRequest)"]
    end

    subgraph FrameBackend ["Frame Processing Pipeline"]
        SubmitFrame --> FrameCtrlStore["Creator/FrameController@store"]
        FrameCtrlStore --> FrameSvcCreate["FrameService::create()"]
        FrameSvcCreate --> StoreDisk["Storage: Simpan file overlay PNG & Thumbnail"]
        FrameSvcCreate --> ParseSlots["Hitung slot_count, coordinates JSON, default_slot_geometry"]
        FrameSvcCreate --> FrameTable[("Tabel: frames\nis_active: true, price_points, slot_count")]
    end

    subgraph CatalogPipeline ["Katalog & Bilik Pengguna"]
        FrameTable --> CatalogCtrl["FrameCatalogController@index"]
        CatalogCtrl --> FilterSvc["FrameFilterService::apply()"]
        FilterSvc --> CatalogView["view('frames.index')\n(Filter: Kategori, Kreator, Rasio, Harga)"]
        CatalogView --> UserBooth["Pilih Frame -> Redirect ke Bilik Foto (/booth/room)"]
    end
```

---

## 5. Domain 5: Super Admin Governance & Maker-Checker

Memetakan keamanan finansial, perubahan kurs token, promo, dan manajemen pengguna yang diawasi oleh Super Admin.

```mermaid
flowchart TD
    Admin["👑 Super Admin"] --> AdminRoutes["routes/web.php (prefix: admin)"]

    subgraph TokenRateControl ["1. Kurs Token (Maker-Checker)"]
        AdminRoutes --> RateCtrl["TokenRateController"]
        RateCtrl -- "1. Usulkan Kurs Baru" --> RateProp["RateService::propose(maker, data)"]
        RateProp --> RatePending[("Tabel: token_rates (status: pending)")]
        RateCtrl -- "2. Setujui Kurs (Checker Lain)" --> RateAppr["RateService::approve(checker)"]
        RateAppr --> RateActive[("Tabel: token_rates (status: active)")]
    end

    subgraph PromoControl ["2. Promosi & Bonus Token"]
        AdminRoutes --> PromoCtrl["PromotionController"]
        PromoCtrl --> PromoSvc_P["PromotionService::propose() & approve()"]
        PromoSvc_P --> PromoTiers[("Tabel: promotions & promotion_tiers")]
        PromoCtrl --> PromoPause["PromotionService::pause() / resume()"]
    end

    subgraph ReviewControl ["3. Review & Clawback Transaksi"]
        AdminRoutes --> TopupAdminCtrl["TopupAdminController"]
        TopupAdminCtrl --> ApproveReview["TopupCreditService::approveReview()"]
        TopupAdminCtrl --> RejectReview["TopupCreditService::rejectReview(freezeWallet)"]
        TopupAdminCtrl --> Clawback["TopupCreditService::clawback() (Batalkan Token Curang)"]
    end

    subgraph UserControl ["4. User & Bilik Management"]
        AdminRoutes --> UserCtrl["UserController (CRUD User, Role, Toggle Status)"]
        AdminRoutes --> SessionAdmin["Admin/SessionController (Monitor Bilik Aktif, Force Terminate)"]
    end

    RateAppr --> AuditLogSvc["AuditLogger::log() -> Tabel: audit_logs"]
    PromoSvc_P --> AuditLogSvc
    Clawback --> AuditLogSvc
```

---

## 6. Domain 1: Autentikasi & Registrasi (Auth Flow)

```mermaid
flowchart LR
    Visitor["Pengunjung Baru"] --> ChooseAuth{"Metode Masuk"}

    ChooseAuth -- "Google SSO" --> GoogleRedirect["GET /auth/google/redirect\nGoogleAuthController@redirect"]
    GoogleRedirect --> GoogleAPI["Google OAuth 2.0 Provider"]
    GoogleAPI --> GoogleCallback["GET /auth/google/callback\nGoogleAuthController@callback"]
    GoogleCallback --> FindOrCreateUser["Cari / Buat User berdasarkan google_id"]

    ChooseAuth -- "Registrasi Biasa" --> RegisterView["GET /register\nRegisterController@create"]
    RegisterView --> RegisterStore["POST /register\nRegisterController@store"]
    RegisterStore --> RegService["RegisterService::register()"]
    RegService --> CreateUser["User::create(role: user)"]
    RegService --> TrialGrant["TrialTokenGrant::grant(user)\n(Beri Bonus Token Percobaan)"]

    ChooseAuth -- "Kreator Baru" --> CreatorReg["POST /creator/register\nCreatorRegisterController@store"]
    CreatorReg --> CreateCreator["User::create(role: creator)"]

    FindOrCreateUser --> InitWallet["User::walletOrCreate()"]
    CreateUser --> InitWallet
    CreateCreator --> InitWallet

    InitWallet --> AuthLogin["Auth::login() -> Redirect /dashboard"]
```

---

## 7. Matriks Navigasi Cepat Kode (File-to-Function Cheat Sheet)

Gunakan tabel ini untuk melompat langsung ke file yang Anda butuhkan berdasarkan aksi:

| Kebutuhan Anda | File Controller | Service Terkait | Model Terkait |
| :--- | :--- | :--- | :--- |
| **Logika Bilik Foto & Ruang Tunggu** | [`PhotoSessionController.php`](file:///d:/PBL-SEFRAME/app/Http/Controllers/User/PhotoSessionController.php) | [`RoomRoster.php`](file:///d:/PBL-SEFRAME/app/Services/Session/RoomRoster.php) | `PhotoSession`, `SessionPhoto` |
| **Sinyal WebRTC (Offer/Answer/ICE)** | [`SessionSignalController.php`](file:///d:/PBL-SEFRAME/app/Http/Controllers/User/SessionSignalController.php) | *(Direct polling database)* | `SessionSignal` |
| **Tampilan Bilik & Engine Frontend** | *(Blade View)* | *(Client JavaScript di baris 1000–3500)* | [`show.blade.php`](file:///d:/PBL-SEFRAME/resources/views/user/sessions/show.blade.php) |
| **Top-up Saldo & Estimasi Token** | [`TopupController.php`](file:///d:/PBL-SEFRAME/app/Http/Controllers/User/TopupController.php) | [`TopupService.php`](file:///d:/PBL-SEFRAME/app/Services/Payment/TopupService.php), [`TokenConverter.php`](file:///d:/PBL-SEFRAME/app/Services/Payment/TokenConverter.php) | `Topup`, `TopupQuote` |
| **Webhook Midtrans Snap** | [`MidtransNotificationController.php`](file:///d:/PBL-SEFRAME/app/Http/Controllers/MidtransNotificationController.php) | [`TopupCreditService.php`](file:///d:/PBL-SEFRAME/app/Services/Payment/TopupCreditService.php), [`MidtransClient.php`](file:///d:/PBL-SEFRAME/app/Services/Payment/MidtransClient.php) | `PaymentNotification`, `Wallet`, `LedgerEntry` |
| **Pembuatan Frame & Unggah Overlay**| [`Creator/FrameController.php`](file:///d:/PBL-SEFRAME/app/Http/Controllers/Creator/FrameController.php) | [`FrameService.php`](file:///d:/PBL-SEFRAME/app/Services/Creator/FrameService.php) | `Frame` |
| **Pencarian & Filter Frame** | [`FrameCatalogController.php`](file:///d:/PBL-SEFRAME/app/Http/Controllers/FrameCatalogController.php) | [`FrameFilterService.php`](file:///d:/PBL-SEFRAME/app/Services/Creator/FrameFilterService.php) | `Frame` |
| **Pengaturan Kurs & Promo Admin** | [`TokenRateController.php`](file:///d:/PBL-SEFRAME/app/Http/Controllers/Admin/TokenRateController.php), [`PromotionController.php`](file:///d:/PBL-SEFRAME/app/Http/Controllers/Admin/PromotionController.php) | [`RateService.php`](file:///d:/PBL-SEFRAME/app/Services/Payment/RateService.php), [`PromotionService.php`](file:///d:/PBL-SEFRAME/app/Services/Payment/PromotionService.php) | `TokenRate`, `Promotion`, `AuditLog` |
| **Login Google & Registrasi** | [`GoogleAuthController.php`](file:///d:/PBL-SEFRAME/app/Http/Controllers/Auth/GoogleAuthController.php), [`RegisterController.php`](file:///d:/PBL-SEFRAME/app/Http/Controllers/Auth/RegisterController.php) | [`RegisterService.php`](file:///d:/PBL-SEFRAME/app/Services/Auth/RegisterService.php), [`TrialTokenGrant.php`](file:///d:/PBL-SEFRAME/app/Services/Payment/TrialTokenGrant.php) | `User`, `Role`, `Wallet` |
