<div class="kpi-grid" id="kpiGrid">
    <!-- Card 1: Total Risiko -->
    <div class="kpi-card">
        <div class="kpi-icon icon-blue">
            <i class="ti ti-shield-check"></i>
        </div>
        <div class="kpi-body">
            <span>Total Risiko</span>
            <b id="kTotalRisiko">0</b>
            <div class="kpi-desc">Risiko teridentifikasi</div>
        </div>
        <div class="kpi-bar" id="kBarRisiko" style="--p:100%; --c:#3b82f6;">
            <div style="width: 100%; background: #3b82f6;"></div>
        </div>
    </div>

    <!-- Card 2: Risiko Terjadi -->
    <div class="kpi-card">
        <div class="kpi-icon icon-red">
            <i class="ti ti-alert-triangle"></i>
        </div>
        <div class="kpi-body">
            <span>Risiko Terjadi</span>
            <b id="kRisikoTerjadi" style="color: #dc2626;">0</b>
            <div class="kpi-desc">Risiko dengan status Terjadi (T)</div>
        </div>
        <div class="kpi-bar" id="kBarRisikoTerjadi" style="--p:0%; --c:#dc2626;">
            <div style="width: 0%; background: #dc2626;"></div>
        </div>
    </div>

    <!-- Card 3: Total RTP -->
    <div class="kpi-card">
        <div class="kpi-icon icon-purple">
            <i class="ti ti-list-check"></i>
        </div>
        <div class="kpi-body">
            <span>Total RTP</span>
            <b id="kTotalRtp">0</b>
            <div class="kpi-desc">Rencana penanganan risiko</div>
        </div>
        <div class="kpi-bar" id="kBarRtp" style="--p:0%; --c:#8b5cf6;">
            <div style="width: 0%; background: #8b5cf6;"></div>
        </div>
    </div>

    <!-- Card 4: Realisasi RTP -->
    <div class="kpi-card">
        <div class="kpi-icon icon-green">
            <i class="ti ti-chart-pie"></i>
        </div>
        <div class="kpi-body">
            <span>Realisasi RTP</span>
            <b id="kRealisasi">0 (0%)</b>
            <div class="kpi-desc">Progress pelaksanaan</div>
        </div>
        <div class="kpi-bar" id="kBarRealisasi" style="--p:0%; --c:#10b981;">
            <div style="width: 0%; background: #10b981;"></div>
        </div>
    </div>
</div>