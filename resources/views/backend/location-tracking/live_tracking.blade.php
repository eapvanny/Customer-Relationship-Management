@extends('backend.layouts.master')

@section('pageTitle')
    Live Sales Tracking
@endsection

@section('extraStyle')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">

<style>
    .tracking-dashboard {
        color: #263445;
    }

    .tracking-card {
        background: #fff;
        border: 1px solid #edf0f4;
        border-radius: 12px;
        padding: 18px;
        height: 130px;
        box-shadow: 0 2px 8px rgba(0,0,0,.025);
    }

    .tracking-card .card-icon {
        width: 42px;
        height: 42px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 19px;
    }

    .tracking-card h3 {
        font-size: 29px;
        font-weight: 750;
        margin: 4px 0;
    }
    .leaflet-control-attribution {
            display: none;
        }

    .tracking-card small {
        color: #818b99;
    }

    .tracking-layout {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 290px;
        background: white;
        border: 1px solid #edf0f4;
        border-radius: 13px;
        overflow: hidden;
        min-height: 610px;
    }

    .tracking-map-section {
        min-width: 0;
        position: relative;
        padding: 12px;
    }

    #liveMap {
        width: 100%;
        height: 585px;
        border-radius: 9px;
        z-index: 1;
        background: #edf2f5;
    }

    .map-toolbar {
        position: absolute;
        z-index: 500;
        top: 22px;
        left: 22px;
        right: 22px;
        display: flex;
        flex-wrap: wrap;
        gap: 9px;
        pointer-events: none;
    }

    .map-toolbar > * {
        pointer-events: auto;
    }

    .map-control {
        background: white;
        border: 1px solid #e9edf2;
        border-radius: 8px;
        padding: 9px 12px;
        box-shadow: 0 2px 8px rgba(0,0,0,.07);
        height: 40px;
        font-size: 13px;
        outline: none;
    }

    .map-search {
        width: 230px;
    }

    .map-live-indicator {
        position: absolute;
        top: 72px;
        left: 22px;
        z-index: 500;
        background: white;
        padding: 10px 14px;
        border-radius: 9px;
        font-size: 12px;
        box-shadow: 0 2px 8px rgba(0,0,0,.07);
    }

    .live-dot {
        display: inline-block;
        width: 8px;
        height: 8px;
        background: #17b987;
        border-radius: 50%;
        margin-right: 5px;
    }

    .team-panel {
        border-left: 1px solid #edf0f4;
        display: flex;
        flex-direction: column;
        min-width: 0;
    }

    .team-panel-header {
        padding: 19px 16px;
        border-bottom: 1px solid #edf0f4;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .team-panel-header h5 {
        font-weight: 700;
        margin: 0;
    }

    .team-list {
        overflow-y: auto;
        max-height: 530px;
    }

    .team-member {
        display: flex;
        align-items: center;
        padding: 12px 13px;
        border-bottom: 1px solid #f0f2f5;
        cursor: pointer;
        gap: 10px;
        transition: background .2s;
    }

    .team-member:hover,
    .team-member.active {
        background: #f5f9ff;
    }

    .member-avatar {
        width: 45px;
        height: 45px;
        min-width: 45px;
        border-radius: 50%;
        overflow: hidden;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .member-avatar img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        border-radius: 50%;
        display: block;
    }

    .member-info {
        flex: 1;
        min-width: 0;
    }

    .member-info strong {
        display: block;
        font-size: 12px;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .member-info small {
        font-size: 11px;
        color: #8993a1;
    }

    .member-status {
        text-align: right;
        font-size: 11px;
        white-space: nowrap;
    }

    .status-working { color: #159b70; }
    .status-break { color: #d99b18; }
    .status-offline { color: #8993a1; }

    .team-panel-footer {
        margin-top: auto;
        padding: 15px;
        text-align: center;
        border-top: 1px solid #edf0f4;
    }

    .tracking-summary {
        background: white;
        border: 1px solid #edf0f4;
        border-radius: 12px;
        padding: 17px;
        margin-top: 16px;
        display: flex;
        flex-wrap: wrap;
        justify-content: space-around;
        gap: 15px;
    }

    .summary-item {
        display: flex;
        align-items: center;
        gap: 9px;
        font-size: 13px;
    }

    .summary-item strong {
        font-size: 17px;
        margin-left: 8px;
    }

    /* Custom map markers */

    .sales-marker {
        background: transparent !important;
        border: none !important;
    }

    .sales-marker-wrapper {
        width: 54px;
        height: 68px;
        position: relative;
    }

    /* Pin */
    .sales-marker-pin {
        position: absolute;
        top: 2px;
        left: 5px;
        width: 44px;
        height: 44px;
        border: 3px solid #fff;
        border-radius: 50% 50% 50% 0;
        transform: rotate(-45deg);
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 2px 6px rgba(0,0,0,0.25);
        z-index: 2;
    }

    /* Photo */
    .sales-marker-photo {
        width: 36px;
        height: 36px;
        border-radius: 50%;
        overflow: hidden;
        background: #fff;
        transform: rotate(45deg);
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .sales-marker-photo img {
        width: 100% !important;
        height: 100% !important;
        object-fit: cover !important;
        border-radius: 50%;
        display: block;
    }

    .sales-marker-photo span {
        color: #fff;
        font-size: 12px;
        font-weight: 600;
    }

    /* Blue Location Dot */
    .sales-marker-dot {
        position: absolute;
        width: 12px;
        height: 12px;
        background: #159b70;
        border: 2px solid #fff;
        border-radius: 50%;
        left: 19px;
        bottom: 0;
        z-index: 3;
        box-sizing: content-box;
    }

    .map-user-popup {
        min-width: 150px;
        font-size: 12px;
    }

    @media(max-width: 1100px) {
        .tracking-layout {
            grid-template-columns: minmax(0, 1fr) 250px;
        }
    }

    @media(max-width: 767px) {
        .tracking-layout {
            grid-template-columns: 1fr;
        }

        #liveMap {
            height: 450px;
        }

        .team-panel {
            border-left: none;
            border-top: 1px solid #edf0f4;
        }

        .team-list {
            max-height: 300px;
        }

        .map-search {
            width: 150px;
        }
    }
</style>
@endsection

@section('pageContent')
<div class="container-fluid tracking-dashboard">

    {{-- Dashboard Cards --}}
    <div class="row mb-3">

        <div class="col-xl-3 col-md-6 mb-3">
            <div class="tracking-card">
                <div class="d-flex justify-content-between">
                    <div>
                        <small>Active Reps</small>
                        <h3 id="activeCount">0</h3>
                        <small>Currently working</small>
                    </div>
                    <div class="card-icon"
                         style="background:#e4f8ef;color:#18a879;">
                        <i class="fas fa-user-check"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-3">
            <div class="tracking-card">
                <div class="d-flex justify-content-between">
                    <div>
                        <small>On Break</small>
                        <h3 id="breakCount">0</h3>
                        <small>Currently on break</small>
                    </div>
                    <div class="card-icon"
                         style="background:#fff6df;color:#e7a51a;">
                        <i class="fas fa-mug-hot"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-3">
            <div class="tracking-card">
                <div class="d-flex justify-content-between">
                    <div>
                        <small>Not Working</small>
                        <h3 id="offlineCount">0</h3>
                        <small>Currently offline</small>
                    </div>
                    <div class="card-icon"
                         style="background:#fce8ef;color:#e65a83;">
                        <i class="fas fa-user-times"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-3">
            <div class="tracking-card">
                <div class="d-flex justify-content-between">
                    <div>
                        <small>Live Now</small>
                        <h3 id="liveCount">0</h3>
                        <small style="color:#18a879;">Live GPS updates</small>
                    </div>
                    <div class="card-icon"
                         style="background:#f0edff;color:#7955d9;">
                        <i class="fas fa-wave-square"></i>
                    </div>
                </div>
            </div>
        </div>

    </div>

    {{-- Map and Team Panel --}}
    <div class="tracking-layout">

        <div class="tracking-map-section">

            <div class="map-toolbar">
                <input type="date"
                            id="mapBydate"
                            class="map-control"
                            value="{{ now()->format('Y-m-d') }}">
                <select id="teamFilter" class="map-control">
                    <option value="all">All SUP</option>
                    @foreach ($userSup as $sup)
                        <option value="{{ $sup->id }}">
                            {{ $sup->family_name }} {{ $sup->name }}
                            ({{ $sup->username }})
                        </option>
                    @endforeach
                </select>

                <select id="statusFilter" class="map-control">
                    <option value="all">All Statuses</option>
                    <option value="working">Working</option>
                    <option value="break">On Break</option>
                    <option value="offline">Offline</option>
                </select>

                <input type="search"
                       id="memberSearch"
                       class="map-control map-search"
                       placeholder="Search reps or locations">

            </div>

            <div class="map-live-indicator">
                <span class="live-dot"></span>
                <strong>Live</strong>
                <span class="ml-2">
                    <span id="updateCount">0</span> updates
                </span>
            </div>

            <div id="liveMap"></div>
            <button type="button" id="clearHistory">
                Clear History
            </button>
        </div>

        {{-- Team Status --}}
        <div class="team-panel">

            <div class="team-panel-header">
                <h5>Team Status (<span id="teamCount">0</span>)</h5>
                <span class="text-muted">
                    <i class="fas fa-users"></i>
                </span>
            </div>

            <div class="team-list" id="teamList">
                <div class="text-center text-muted p-4">
                    Loading team members...
                </div>
            </div>

            <div class="team-panel-footer">
                <small class="text-muted">
                    Last synchronization:
                    <span id="lastSync">--</span>
                </small>
            </div>

        </div>

    </div>

    {{-- Bottom Summary --}}
    <div class="tracking-summary">

        <div class="summary-item">
            <span class="live-dot"></span>
            Working
            <strong id="summaryWorking">0</strong>
        </div>

        <div class="summary-item">
            <span style="color:#e6ad30;">●</span>
            On Break
            <strong id="summaryBreak">0</strong>
        </div>

        <div class="summary-item">
            <span style="color:#8993a1;">●</span>
            Offline
            <strong id="summaryOffline">0</strong>
        </div>

        <div class="summary-item">
            <i class="fas fa-users" style="color:#7955d9;"></i>
            Total Reps
            <strong id="summaryTotal">0</strong>
        </div>

    </div>
</div>
@endsection



@section('extraScript')

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

    <script>
        document.addEventListener('DOMContentLoaded', function () {

            'use strict';

            // =====================================================
            // 1. DOM HELPERS
            // =====================================================

            const el = (id) => document.getElementById(id);

            function setText(id, value) {
                const element = el(id);

                if (element) {
                    element.textContent = value;
                }
            }

            function addSafeListener(id, event, callback) {
                const element = el(id);

                if (!element) {
                    console.warn(`Element #${id} not found.`);
                    return;
                }

                element.addEventListener(event, callback);
            }

            // =====================================================
            // 2. MAP INITIALIZATION
            // =====================================================

            const mapElement = el('liveMap');

            if (!mapElement) {
                console.error('Live map element #liveMap was not found.');
                return;
            }

            if (typeof L === 'undefined') {
                console.error('Leaflet library is not loaded.');
                return;
            }

            if (mapElement._leaflet_id) {
                console.error('Leaflet map is already initialized.');
                return;
            }

            const DEFAULT_CENTER = [11.5564, 104.9282];

            const map = L.map('liveMap', {
                zoomControl: false,
                preferCanvas: true
            }).setView(DEFAULT_CENTER, 12);

            L.tileLayer(
                'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
                {
                    maxZoom: 19,
                    attribution: '&copy; OpenStreetMap'
                }
            ).addTo(map);

            L.control.zoom({
                position: 'topright'
            }).addTo(map);

            // Track whether the user manually moved or zoomed the map.
            let mapHasUserInteracted = false;

            // Only fit the map on the first successful load.
            let shouldFitMapInitially = true;

            map.on('dragstart', function () {
                mapHasUserInteracted = true;
            });

            map.on('zoomstart', function () {
                mapHasUserInteracted = true;
            });

            // =====================================================
            // 3. MAP DATA AND STATE
            // =====================================================

            const markers = new Map();
            const trails = new Map();
            const members = new Map();

            const historyLayers = L.layerGroup().addTo(map);

            let totalUpdates = 0;
            let selectedUser = null;
            let isHistoricalMode = false;

            let isLoadingActiveUsers = false;
            let reloadPending = false;

            let historyRequestId = 0;

            const colors = [
                '#2777e7',
                '#19a779',
                '#7955d9',
                '#e59a18',
                '#e65c83',
                '#788795'
            ];

            const TODAY = @json(now()->toDateString());

            // =====================================================
            // 4. HELPER FUNCTIONS
            // =====================================================

            function escapeHtml(value) {

                return String(value ?? '').replace(/[&<>"']/g, function (char) {

                    return ({
                        '&': '&amp;',
                        '<': '&lt;',
                        '>': '&gt;',
                        '"': '&quot;',
                        "'": '&#039;'
                    })[char];

                });
            }

            function getInitials(name) {

                return (name || 'User')
                    .trim()
                    .split(/\s+/)
                    .slice(0, 2)
                    .map(word => word.charAt(0).toUpperCase())
                    .join('');
            }

            function getColor(userId) {

                const id = Number(userId) || 0;

                return colors[Math.abs(id) % colors.length];
            }

            function getStatus(user) {

                return String(user.status || 'working').toLowerCase();
            }

            function getStatusLabel(status) {

                const labels = {
                    working: 'Working',
                    break: 'On Break',
                    offline: 'Offline'
                };

                return labels[status] || 'Working';
            }

            function getCoordinates(data) {

                const lat = Number(data.latitude);
                const lng = Number(data.longitude);

                if (
                    !Number.isFinite(lat) ||
                    !Number.isFinite(lng) ||
                    Math.abs(lat) > 90 ||
                    Math.abs(lng) > 180
                ) {
                    return null;
                }

                return [lat, lng];
            }

            function formatLastSeen(date) {

                if (!date) return 'Unknown';

                const parsed = new Date(date);

                if (isNaN(parsed.getTime())) {
                    return 'Unknown';
                }

                const seconds = Math.max(
                    0,
                    Math.floor((Date.now() - parsed.getTime()) / 1000)
                );

                if (seconds < 60) {
                    return seconds + ' sec ago';
                }

                if (seconds < 3600) {
                    return Math.floor(seconds / 60) + ' min ago';
                }

                if (seconds < 86400) {
                    return Math.floor(seconds / 3600) + ' hr ago';
                }

                const days = Math.floor(seconds / 86400);
                const hours = Math.floor((seconds % 86400) / 3600);

                if (hours > 0) {
                    return `${days} day${days > 1 ? 's' : ''} ${hours} hr ago`;
                }

                return `${days} day${days > 1 ? 's' : ''} ago`;
            }

            function createMarkerIcon(user) {
                const color = getColor(user.user_id);
                const initials = escapeHtml(getInitials(user.name));
                const photoUrl = user.photo || user.avatar_url || null;

                const avatarContent = photoUrl
                    ? `<img src="${escapeHtml(photoUrl)}"
                            onerror="this.style.display='none';
                            this.nextElementSibling.style.display='flex';">
                    <span style="display:none;">${initials}</span>`
                    : `<span>${initials}</span>`;

                return L.divIcon({
                    className: 'sales-marker',
                    html: `
                        <div class="sales-marker-wrapper">

                            <div class="sales-marker-pin" style="background:${color}">
                                <div class="sales-marker-photo">
                                    ${avatarContent}
                                </div>
                            </div>

                            <!-- Location Dot -->
                            <div class="sales-marker-dot"></div>

                        </div>
                    `,
                    iconSize: [54, 68],
                    iconAnchor: [27, 66],
                    popupAnchor: [0, -58]
                });
            }

            function popupHtml(user) {

                const name = escapeHtml(user.name || 'User');

                return `
                    <div class="map-user-popup">

                        <strong>${name}</strong>

                        <hr style="margin:6px 0">

                        <div>
                            ${escapeHtml(getStatusLabel(getStatus(user)))}
                        </div>

                        <div>
                            Last seen:
                            ${escapeHtml(formatLastSeen(user.recorded_at))}
                        </div>

                        <div>
                            Accuracy:
                            ${escapeHtml(user.accuracy ?? 'N/A')} m
                        </div>

                    </div>
                `;
            }

            // =====================================================
            // 5. REMOVE LIVE MARKER
            // =====================================================

            function removeLiveMarker(userId) {

                userId = String(userId);

                if (markers.has(userId)) {

                    map.removeLayer(markers.get(userId));

                    markers.delete(userId);
                }
            }

            // =====================================================
            // 6. UPDATE GPS MARKER AND TRAIL
            // =====================================================

            function updateMarker(data) {

                if (!data || data.user_id === undefined || data.user_id === null) {
                    console.warn('Invalid GPS user data:', data);
                    return;
                }

                const userId = String(data.user_id);

                // Merge with existing user data.
                const user = {
                    ...(members.get(userId) || {}),
                    ...data,
                    user_id: userId
                };

                user.name =
                    data.name ||
                    data.user_name ||
                    user.name ||
                    'User';

                user.recorded_at =
                    data.recorded_at ||
                    data.last_seen_at ||
                    user.recorded_at;

                user.last_seen_at =
                    data.last_seen_at ||
                    user.last_seen_at ||
                    data.recorded_at ||
                    user.recorded_at;

                user.status = getStatus(user);

                members.set(userId, user);

                // Remove offline marker in live mode.
                if (user.status === 'offline' && !isHistoricalMode) {

                    removeLiveMarker(userId);

                    renderTeam();
                    updateSummary();

                    return;
                }

                const point = getCoordinates(data);

                if (!point) {

                    renderTeam();
                    updateSummary();

                    return;
                }

                // -------------------------------------
                // CREATE OR UPDATE EXISTING MARKER
                // -------------------------------------

                let marker = markers.get(userId);

                if (!marker) {

                    marker = L.marker(point, {
                        icon: createMarkerIcon(user)
                    }).addTo(map);

                    marker.on('click', function () {
                        selectUser(userId);
                    });

                    markers.set(userId, marker);

                } else {

                    // Update position without recreating marker.
                    marker.setLatLng(point);

                    marker.setIcon(createMarkerIcon(user));
                }

                // -------------------------------------
                // CREATE TRACKING TRAIL ONLY ONCE
                // -------------------------------------

                let trail = trails.get(userId);

                if (!trail) {

                    trail = L.polyline([], {

                        color: getColor(userId),
                        weight: 3,
                        opacity: 0.8,
                        lineCap: 'round',
                        lineJoin: 'round'

                    }).addTo(map);

                    trails.set(userId, trail);
                }

                // -------------------------------------
                // ADD NEW GPS POINT
                // -------------------------------------

                const lastPoints = trail.getLatLngs();

                const last = lastPoints[lastPoints.length - 1];

                if (
                    !last ||
                    last.lat !== point[0] ||
                    last.lng !== point[1]
                ) {

                    trail.addLatLng(point);

                    totalUpdates++;

                    setText('updateCount', totalUpdates);
                }

                // Update popup information.
                markerPopup(userId, user);

                renderTeam();
                updateSummary();
            }

            function markerPopup(userId, user) {

                const marker = markers.get(String(userId));

                if (!marker) return;

                marker.bindPopup(popupHtml(user));
            }

            // =====================================================
            // 7. SELECT EMPLOYEE
            // =====================================================

            async function selectUser(userId) {

                selectedUser = String(userId);

                renderTeam();

                const marker = markers.get(selectedUser);

                if (marker) {

                    // Zoom only when user explicitly selects employee.
                    map.setView(marker.getLatLng(), 16);

                }

                await loadHistory(selectedUser);
            }

            // =====================================================
            // 8. RENDER TEAM LIST
            // =====================================================

            function renderTeam() {

                const list = el('teamList');

                if (!list) return;

                const searchInput = el('memberSearch');
                const teamFilter = el('teamFilter');
                const statusFilterElement = el('statusFilter');

                const search = searchInput
                    ? searchInput.value.toLowerCase().trim()
                    : '';

                const team = teamFilter
                    ? teamFilter.value
                    : 'all';

                const statusFilter = statusFilterElement
                    ? statusFilterElement.value
                    : 'all';

                let html = '';
                let visible = 0;

                members.forEach(user => {

                    const status = getStatus(user);

                    const matchesSearch =

                        (user.name || '').toLowerCase().includes(search) ||

                        (user.position || '').toLowerCase().includes(search) ||

                        (user.area || '').toLowerCase().includes(search);

                    const matchesTeam =

                        team === 'all' ||

                        String(user.sup_id) === String(team);

                    const matchesStatus =

                        statusFilter === 'all' ||

                        status === statusFilter;

                    if (
                        !matchesSearch ||
                        !matchesTeam ||
                        !matchesStatus
                    ) {
                        return;
                    }

                    visible++;

                    const color = getColor(user.user_id);

                    const activeClass =
                        selectedUser === String(user.user_id)
                            ? 'active'
                            : '';

                    const name = escapeHtml(user.name || 'User');

                    const area = escapeHtml(
                        user.area || user.position || 'Sales Team'
                    );

                    const photoUrl = user.photo || user.avatar_url || null;

                    const avatarHtml = user.photo
                        ? `<img src="${escapeHtml(user.photo)}"
                                alt="${escapeHtml(user.name)}"
                                onerror="this.style.display='none'; this.parentElement.textContent='${escapeHtml(getInitials(user.name))}'">`
                        : escapeHtml(getInitials(user.name));

                    const connectionLabel =

                        status === 'offline' && user.ended_at
                            ? 'Checked Out'
                            : status === 'offline'
                                ? 'GPS Disconnected'
                                : 'GPS Connected';

                    html += `

                        <div class="team-member ${activeClass}"
                            data-user-id="${escapeHtml(user.user_id)}">

                            <div class="member-avatar"
                                style="background:${color}">

                                ${avatarHtml}

                            </div>

                            <div class="member-info">

                                <strong>${name}</strong>

                                <small>${area}</small>

                            </div>

                            <div class="member-status">

                                <span class="status-${escapeHtml(status)}">

                                    ${escapeHtml(getStatusLabel(status))}

                                </span>

                                <br>

                                <small>${connectionLabel}</small>

                                <br>

                                <small>
                                    ${escapeHtml(
                                        formatLastSeen(
                                            user.last_seen_at || user.recorded_at
                                        )
                                    )}
                                </small>

                            </div>

                        </div>

                    `;
                });

                list.innerHTML = html || `

                    <div class="text-center text-muted p-4">
                        No team members found.
                    </div>

                `;

                list.querySelectorAll('.team-member')
                    .forEach(element => {

                        element.addEventListener('click', function () {

                            selectUser(this.dataset.userId);

                        });

                    });

                setText('teamCount', visible);
            }

            // =====================================================
            // 9. UPDATE SUMMARY
            // =====================================================

            function updateSummary() {

                let working = 0;
                let onBreak = 0;
                let offline = 0;

                members.forEach(user => {

                    const status = getStatus(user);

                    if (status === 'working') {
                        working++;
                    } else if (status === 'break') {
                        onBreak++;
                    } else {
                        offline++;
                    }

                });

                setText('activeCount', working);
                setText('breakCount', onBreak);
                setText('offlineCount', offline);

                setText('liveCount', markers.size);

                setText('summaryWorking', working);
                setText('summaryBreak', onBreak);
                setText('summaryOffline', offline);
                setText('summaryTotal', members.size);

                setText(
                    'lastSync',
                    new Date().toLocaleTimeString()
                );
            }

            // =====================================================
            // 10. LOAD ACTIVE USERS
            // =====================================================

            async function loadActiveUsers() {

                if (isLoadingActiveUsers) {

                    reloadPending = true;

                    return;
                }

                isLoadingActiveUsers = true;

                reloadPending = false;

                try {

                    const dateInput = el('mapBydate');
                    const supInput = el('teamFilter');

                    if (!dateInput || !supInput) {

                        throw new Error(
                            'Date filter or SUP filter element not found.'
                        );
                    }

                    const selectedDate = dateInput.value || TODAY;

                    const selectedSup = supInput.value || 'all';

                    isHistoricalMode = selectedDate !== TODAY;

                    const params = new URLSearchParams({
                        date: selectedDate
                    });

                    if (selectedSup !== 'all') {
                        params.append('sup_id', selectedSup);
                    }

                    // -------------------------------------
                    // REQUEST ACTIVE USERS
                    // -------------------------------------

                    const activeUsersUrl =
                        @json(route('live-tracking.active-users'));

                    const response = await fetch(

                        activeUsersUrl + '?' + params.toString(),

                        {
                            method: 'GET',

                            headers: {
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest'
                            },

                            credentials: 'same-origin'

                        }

                    );

                    if (!response.ok) {

                        throw new Error(
                            `Active Users API error: ${response.status}`
                        );

                    }

                    const users = await response.json();

                    if (!Array.isArray(users)) {

                        throw new Error(
                            'Active Users API must return a JSON array.'
                        );

                    }

                    // -------------------------------------
                    // UPDATE EXISTING MARKERS
                    // DO NOT CLEAR THE MAP
                    // -------------------------------------

                    const receivedUserIds = new Set();

                    users.forEach(user => {

                        if (
                            !user ||
                            user.user_id === undefined ||
                            user.user_id === null
                        ) {
                            return;
                        }

                        receivedUserIds.add(String(user.user_id));

                        updateMarker(user);

                    });

                    // -------------------------------------
                    // REMOVE USERS NO LONGER RETURNED
                    // -------------------------------------

                    // Remove only stale employee layers.
                    // Do not reset map zoom or map center.

                    members.forEach((user, userId) => {

                        if (!receivedUserIds.has(String(userId))) {

                            removeLiveMarker(userId);

                            if (trails.has(userId)) {

                                map.removeLayer(trails.get(userId));

                                trails.delete(userId);
                            }

                            members.delete(userId);
                        }

                    });

                    // -------------------------------------
                    // HANDLE SELECTED EMPLOYEE
                    // -------------------------------------

                    if (
                        selectedUser &&
                        !members.has(String(selectedUser))
                    ) {

                        selectedUser = null;

                        historyRequestId++;

                        historyLayers.clearLayers();

                    }

                    // -------------------------------------
                    // INITIAL MAP FIT ONLY
                    // -------------------------------------

                    // IMPORTANT:
                    // This block runs only on the first successful load.
                    // It never runs during the 15-second auto refresh.

                    if (
                        shouldFitMapInitially &&
                        !mapHasUserInteracted &&
                        markers.size > 0
                    ) {

                        const bounds = L.featureGroup(

                            Array.from(markers.values())

                        ).getBounds();

                        if (bounds.isValid()) {

                            map.fitBounds(bounds.pad(0.15), {
                                maxZoom: 16
                            });

                            shouldFitMapInitially = false;
                        }

                    } else if (markers.size === 0 && shouldFitMapInitially) {

                        shouldFitMapInitially = false;

                    }

                    updateSummary();

                    renderTeam();

                    console.log(
                        'Active users updated successfully:',
                        users.length
                    );

                } catch (error) {

                    console.error('Tracking loading error:', error);

                } finally {

                    isLoadingActiveUsers = false;

                    if (reloadPending) {

                        reloadPending = false;

                        loadActiveUsers();

                    }

                }
            }

            // =====================================================
            // 11. LOAD EMPLOYEE GPS HISTORY
            // =====================================================

            async function loadHistory(userId) {

                const requestId = ++historyRequestId;

                userId = String(userId);

                const dateInput = el('mapBydate');
                const supInput = el('teamFilter');

                if (!dateInput || !supInput) {
                    return;
                }

                const date = dateInput.value || TODAY;

                const selectedSup = supInput.value || 'all';

                historyLayers.clearLayers();

                try {

                    const params = new URLSearchParams({
                        date: date
                    });

                    if (selectedSup !== 'all') {
                        params.append('sup_id', selectedSup);
                    }

                    const historyUrlTemplate =

                        @json(
                            route('live-tracking.history', [
                                'userId' => '__USER_ID__'
                            ])
                        );

                    const url = historyUrlTemplate.replace(

                        '__USER_ID__',

                        encodeURIComponent(userId)

                    ) + '?' + params.toString();

                    console.log('History API:', url);

                    const response = await fetch(url, {

                        method: 'GET',

                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        },

                        credentials: 'same-origin'

                    });

                    if (!response.ok) {

                        throw new Error(
                            `History API error: ${response.status}`
                        );

                    }

                    const result = await response.json();

                    // Ignore old requests.
                    if (
                        requestId !== historyRequestId ||
                        String(selectedUser) !== userId
                    ) {
                        return;
                    }

                    console.log('GPS History Response:', result);

                    if (!Array.isArray(result)) {

                        console.error(
                            'History API did not return an array:',
                            result
                        );

                        return;
                    }

                    // -------------------------------------
                    // VALIDATE AND SORT GPS POINTS
                    // -------------------------------------

                    const points = result

                        .filter(point => {

                            const lat = Number(point.latitude);
                            const lng = Number(point.longitude);

                            return (

                                Number.isFinite(lat) &&
                                Number.isFinite(lng) &&
                                Math.abs(lat) <= 90 &&
                                Math.abs(lng) <= 180 &&
                                point.recorded_at

                            );

                        })

                        .sort((a, b) => {

                            return new Date(a.recorded_at) -
                                new Date(b.recorded_at);

                        });

                    console.log('Valid GPS Points:', points.length);

                    if (points.length === 0) {

                        console.warn(
                            `No GPS history found for user ${userId} on ${date}.`
                        );

                        return;
                    }

                    // -------------------------------------
                    // CREATE ROUTE COORDINATES
                    // -------------------------------------

                    const coordinates = points.map(point => [

                        Number(point.latitude),
                        Number(point.longitude)

                    ]);

                    // -------------------------------------
                    // DRAW DAILY GPS ROUTE
                    // -------------------------------------

                    const route = L.polyline(coordinates, {

                        color: getColor(userId),
                        weight: 5,
                        opacity: 0.9,
                        lineCap: 'round',
                        lineJoin: 'round'

                    }).addTo(historyLayers);

                    // -------------------------------------
                    // DRAW GPS POINTS
                    // -------------------------------------

                    points.forEach((point, index) => {

                        const lat = Number(point.latitude);
                        const lng = Number(point.longitude);

                        const time = new Date(
                            point.recorded_at
                        ).toLocaleTimeString();

                        const isStart = index === 0;
                        const isEnd = index === points.length - 1;

                        let color = '#2777e7';

                        if (isStart) {
                            color = '#16a34a';
                        } else if (isEnd) {
                            color = '#dc2626';
                        }

                        const gpsPoint = L.circleMarker(

                            [lat, lng],

                            {
                                radius: isStart || isEnd ? 8 : 4,
                                color: '#ffffff',
                                weight: 2,
                                fillColor: color,
                                fillOpacity: 1
                            }

                        ).addTo(historyLayers);

                        const pointType =

                            isStart
                                ? 'START LOCATION'
                                : isEnd
                                    ? 'END LOCATION'
                                    : 'GPS LOCATION';

                        gpsPoint.bindPopup(`

                            <div style="min-width:180px">

                                <strong>${pointType}</strong>

                                <hr style="margin:6px 0">

                                <div>
                                    <b>Point:</b> ${index + 1}
                                </div>

                                <div>
                                    <b>Latitude:</b> ${lat}
                                </div>

                                <div>
                                    <b>Longitude:</b> ${lng}
                                </div>

                                <div>
                                    <b>Time:</b> ${escapeHtml(time)}
                                </div>

                                <div>
                                    <b>Accuracy:</b>
                                    ${escapeHtml(point.accuracy ?? 'N/A')} m
                                </div>

                            </div>

                        `);

                    });

                    // -------------------------------------
                    // ZOOM TO HISTORY ROUTE
                    // Only when employee is explicitly selected.
                    // Never called by the 15-second refresh.
                    // -------------------------------------

                    if (
                        requestId !== historyRequestId ||
                        String(selectedUser) !== userId
                    ) {
                        historyLayers.clearLayers();
                        return;
                    }

                    const bounds = route.getBounds();

                    if (bounds.isValid()) {

                        if (coordinates.length === 1) {

                            map.setView(coordinates[0], 17);

                        } else {

                            map.fitBounds(bounds.pad(0.2));

                        }

                    }

                    console.log(
                        'Daily GPS route successfully displayed.'
                    );

                } catch (error) {

                    console.error('History loading error:', error);

                }
            }

            // =====================================================
            // 12. RESET DATA WHEN FILTER CHANGES
            // =====================================================

            function resetMapDataForFilterChange() {

                // Clear markers and trails only when the user
                // intentionally changes the date or SUP filter.

                markers.forEach(marker => {
                    map.removeLayer(marker);
                });

                trails.forEach(trail => {
                    map.removeLayer(trail);
                });

                markers.clear();
                trails.clear();
                members.clear();

                totalUpdates = 0;

                setText('updateCount', '0');

                selectedUser = null;

                historyRequestId++;

                historyLayers.clearLayers();

                renderTeam();
                updateSummary();

                // Do not automatically change map view here.
                // The current zoom and center are preserved.
            }

            // =====================================================
            // 13. DATE FILTER
            // =====================================================

            addSafeListener('mapBydate', 'change', function () {

                resetMapDataForFilterChange();

                loadActiveUsers();

            });

            // =====================================================
            // 14. SUP FILTER
            // =====================================================

            addSafeListener('teamFilter', 'change', function () {

                resetMapDataForFilterChange();

                loadActiveUsers();

            });

            // =====================================================
            // 15. STATUS FILTER
            // =====================================================

            addSafeListener('statusFilter', 'change', function () {

                renderTeam();

            });

            // =====================================================
            // 16. EMPLOYEE SEARCH
            // =====================================================

            addSafeListener('memberSearch', 'input', function () {

                renderTeam();

            });

            // =====================================================
            // 17. CLEAR HISTORY
            // =====================================================

            addSafeListener('clearHistory', 'click', function () {

                historyRequestId++;

                historyLayers.clearLayers();

                selectedUser = null;

                renderTeam();

                console.log('GPS history cleared.');

            });

            // =====================================================
            // 18. LARAVEL ECHO / PUSHER
            // =====================================================

            const trackingStatus = el('trackingStatus');

            function setTrackingStatus(text, className) {

                if (!trackingStatus) return;

                trackingStatus.textContent = text;

                trackingStatus.className = className;

            }

            if (window.Echo) {

                console.log('Laravel Echo initialized.');

                window.Echo.private('crm.live-location')

                    .listen('.location.updated', function (data) {

                        console.log('GPS location updated:', data);

                        if (isHistoricalMode) return;

                        updateMarker({

                            ...data,

                            status: 'working',

                            last_seen_at: new Date().toISOString()

                        });

                    })

                    .listen('.location.stopped', function (data) {

                        console.log('GPS location stopped:', data);

                        if (isHistoricalMode) return;

                        updateMarker({

                            ...data,

                            status: 'offline'

                        });

                    });

                // -------------------------------------
                // PUSHER CONNECTION STATUS
                // -------------------------------------

                const connection =
                    window.Echo.connector?.pusher?.connection;

                if (connection) {

                    connection.bind('connected', function () {

                        setTrackingStatus(
                            'LIVE',
                            'badge badge-success ml-2'
                        );

                        console.log('Pusher connected.');

                    });

                    connection.bind('disconnected', function () {

                        setTrackingStatus(
                            'Disconnected',
                            'badge badge-warning ml-2'
                        );

                        console.warn('Pusher disconnected.');

                    });

                    connection.bind('error', function (error) {

                        setTrackingStatus(
                            'Connection error',
                            'badge badge-danger ml-2'
                        );

                        console.error('Pusher connection error:', error);

                    });

                    if (connection.state === 'connected') {

                        setTrackingStatus(
                            'LIVE',
                            'badge badge-success ml-2'
                        );

                    }

                }

            } else {

                console.error(
                    'Laravel Echo is not initialized. Check resources/js/app.js.'
                );

                setTrackingStatus(
                    'Echo not loaded',
                    'badge badge-danger ml-2'
                );

            }

            // =====================================================
            // 19. INITIAL LOAD
            // =====================================================

            console.log('Live Tracking initialized.');

            loadActiveUsers();

            // =====================================================
            // 20. AUTO REFRESH EVERY 15 SECONDS
            // =====================================================

            setInterval(function () {

                loadActiveUsers();

            }, 15000);

        });
    </script>

@endsection


