import React, { useEffect, useMemo, useState } from 'react';
import './css/Dashboard.css';
import Sidebar from './Sidebar';
import Navbar from './Navbar';
import { apiFetch } from '../utils/apiClient';
import { dashboardPath } from '../utils/dashboardService';
import {
  Bar, BarChart, CartesianGrid, Cell, Legend, Line, LineChart,
  Pie, PieChart, ResponsiveContainer, Tooltip, XAxis, YAxis,
} from 'recharts';

const COLORS = ['#2563eb', '#00B867', '#E36A73', '#D6A21E', '#7c3aed'];

function money(v) {
  if (v == null || Number.isNaN(Number(v))) return 'N/D';
  return Number(v).toLocaleString('es-MX', {
    style: 'currency',
    currency: 'MXN',
    maximumFractionDigits: 2,
  });
}

function pct(v) {
  if (v == null || Number.isNaN(Number(v))) return 'N/D';
  return `${Number(v).toFixed(1)}%`;
}

function Kpi({ title, value, footer, tone = '' }) {
  return (
    <article className={`gsea-kpi-card ${tone}`.trim()}>
      <header><span>{title}</span></header>
      <strong className="gsea-kpi-value">{value}</strong>
      {footer ? <footer>{footer}</footer> : null}
    </article>
  );
}

function ChartCard({ title, children }) {
  return (
    <div
      className="gsea-chart-container"
      style={{
        minHeight: 300,
        minWidth: 0,
        background: '#fff',
        borderRadius: 12,
        padding: 16,
        border: '1px solid #e2e8f0',
      }}
    >
      <h3 style={{ margin: '0 0 0.75rem', fontSize: 15, fontWeight: 600 }}>{title}</h3>
      <div style={{ width: '100%', height: 240 }}>{children}</div>
    </div>
  );
}

const initialRange = () => {
  const to = new Date();
  const from = new Date(to.getFullYear(), to.getMonth() - 5, 1);
  const fmt = (d) => {
    const y = d.getFullYear();
    const m = String(d.getMonth() + 1).padStart(2, '0');
    const day = String(d.getDate()).padStart(2, '0');
    return `${y}-${m}-${day}`;
  };
  return { from: fmt(from), to: fmt(to) };
};

export default function BusinessDashboard() {
  const [sidebarExpanded, setSidebarExpanded] = useState(true);
  const [range, setRange] = useState(initialRange);
  const [data, setData] = useState(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');

  useEffect(() => {
    let alive = true;
    setLoading(true);
    setError('');
    const path = dashboardPath('/dashboard/negocio', { from: range.from, to: range.to });
    apiFetch(path)
      .then((json) => { if (alive) setData(json); })
      .catch((err) => {
        if (alive) setError(err.message || 'No se pudo cargar el dashboard de negocio.');
      })
      .finally(() => { if (alive) setLoading(false); });
    return () => { alive = false; };
  }, [range.from, range.to]);

  const fin = data?.financiero;
  const op = data?.operativo;
  const conv = data?.conversion;
  const mar = data?.margenes;
  const mensual = data?.series?.mensual || [];
  const porPlan = fin?.ingresos_por_plan || [];
  const estadoPagos = data?.series?.estado_pagos || [];
  const nuevosRec = data?.series?.nuevos_vs_recurrentes || [];

  const growthTone = useMemo(() => {
    const g = fin?.crecimiento_ingresos_pct;
    if (g == null) return '';
    return g >= 0 ? 'is-emerald' : 'is-danger';
  }, [fin?.crecimiento_ingresos_pct]);

  return (
    <div className="gsea-dashboard-page">
      <Sidebar onExpand={setSidebarExpanded} />
      <main
        className="gsea-dashboard-main"
        style={{ '--gsea-sidebar-width': sidebarExpanded ? '248px' : '72px' }}
      >
        <Navbar />
        <div className="gsea-dashboard-content">
          <header
            className="gsea-dashboard-heading"
            style={{
              display: 'flex',
              flexWrap: 'wrap',
              gap: '1rem',
              justifyContent: 'space-between',
              alignItems: 'flex-end',
            }}
          >
            <div>
              <h1 className="gsea-welcome-title" style={{ margin: 0 }}>Dashboard de negocio GSEA</h1>
              <p className="gsea-date-subtitle" style={{ margin: '0.35rem 0 0' }}>
                Ingresos por planes SaaS · {data?.from || '…'} → {data?.to || '…'}
              </p>
            </div>
            <div style={{ display: 'flex', flexWrap: 'wrap', gap: '0.75rem', alignItems: 'center' }}>
              <label style={{ fontSize: 13, display: 'flex', gap: 6, alignItems: 'center' }}>
                Desde
                <input
                  type="date"
                  value={range.from}
                  onChange={(e) => setRange((r) => ({ ...r, from: e.target.value }))}
                />
              </label>
              <label style={{ fontSize: 13, display: 'flex', gap: 6, alignItems: 'center' }}>
                Hasta
                <input
                  type="date"
                  value={range.to}
                  onChange={(e) => setRange((r) => ({ ...r, to: e.target.value }))}
                />
              </label>
            </div>
          </header>

          {loading && <div role="status" className="gsea-dashboard-state">Cargando métricas…</div>}
          {error && <div role="alert" className="gsea-dashboard-state is-error">{error}</div>}

          {!loading && !error && data && (
            <>
              <section className="gsea-kpi-grid" aria-label="Financiero">
                <Kpi title="Ingresos totales" value={money(fin.ingresos_totales)} footer="Pagos success" tone="is-emerald" />
                <Kpi title="Crecimiento ingresos" value={pct(fin.crecimiento_ingresos_pct)} footer="Vs mes anterior" tone={growthTone} />
                <Kpi title="Ticket promedio" value={money(fin.ticket_promedio)} footer="Por cobro exitoso" tone="is-blue" />
                <Kpi title="Reembolsos" value={money(fin.reembolsos_totales)} footer={`Tasa ${pct(fin.tasa_reembolso_pct)}`} tone="is-danger" />
              </section>

              <section className="gsea-kpi-grid" aria-label="Operativo" style={{ marginTop: '1rem' }}>
                <Kpi title="Transacciones" value={op.transacciones_totales} footer="Intentos en el periodo" />
                <Kpi title="Pagos exitosos" value={op.pagos_exitosos} footer={`Tasa éxito ${pct(op.tasa_exito_pct)}`} tone="is-emerald" />
                <Kpi title="Pagos fallidos" value={op.pagos_fallidos} footer="Declinados / error" tone="is-danger" />
                <Kpi title="Workspaces con pago" value={op.workspaces_activos_con_pago} footer="Clientes activos" tone="is-blue" />
              </section>

              <section className="gsea-kpi-grid" aria-label="Conversión y márgenes" style={{ marginTop: '1rem' }}>
                <Kpi title="Conversión de pago" value={pct(conv.tasa_conversion_pct)} footer="Éxitos / intentos" />
                <Kpi title="Churn rate" value={pct(conv.churn_rate_pct)} footer="Pérdida vs mes previo" />
                <Kpi title="LTV aprox." value={money(conv.ltv)} footer="Ingreso / workspace" />
                <Kpi
                  title="Margen bruto"
                  value={money(mar.margen_bruto)}
                  footer={`${pct(mar.margen_porcentual_pct)} · comisiones ${money(mar.comisiones_pasarela)}`}
                  tone="is-emerald"
                />
              </section>

              <section
                aria-label="Gráficas"
                style={{
                  display: 'grid',
                  gridTemplateColumns: 'repeat(auto-fit, minmax(min(100%, 360px), 1fr))',
                  gap: '1rem',
                  marginTop: '1.25rem',
                  width: '100%',
                  minWidth: 0,
                }}
              >
                <ChartCard title="Ingresos mensuales">
                  <ResponsiveContainer width="100%" height="100%">
                    <LineChart data={mensual} margin={{ top: 8, right: 12, left: 0, bottom: 0 }}>
                      <CartesianGrid stroke="#e2e8f0" strokeDasharray="3 4" vertical={false} />
                      <XAxis dataKey="name" tick={{ fontSize: 11 }} />
                      <YAxis tick={{ fontSize: 10 }} tickFormatter={(v) => (v >= 1000 ? `${Math.round(v / 1000)}k` : v)} />
                      <Tooltip formatter={(v) => money(v)} />
                      <Line type="monotone" dataKey="ingresos" stroke="#2563eb" strokeWidth={2.5} dot={false} />
                    </LineChart>
                  </ResponsiveContainer>
                </ChartCard>

                <ChartCard title="Éxitos vs fallidos">
                  <ResponsiveContainer width="100%" height="100%">
                    <BarChart data={mensual} margin={{ top: 8, right: 12, left: 0, bottom: 0 }}>
                      <CartesianGrid stroke="#e2e8f0" strokeDasharray="3 4" vertical={false} />
                      <XAxis dataKey="name" tick={{ fontSize: 11 }} />
                      <YAxis tick={{ fontSize: 10 }} allowDecimals={false} />
                      <Tooltip />
                      <Legend />
                      <Bar dataKey="exitosos" fill="#00B867" name="Exitosos" radius={[4, 4, 0, 0]} />
                      <Bar dataKey="fallidos" fill="#E36A73" name="Fallidos" radius={[4, 4, 0, 0]} />
                    </BarChart>
                  </ResponsiveContainer>
                </ChartCard>

                <ChartCard title="Ingresos por plan">
                  <ResponsiveContainer width="100%" height="100%">
                    <BarChart data={porPlan} layout="vertical" margin={{ top: 8, right: 12, left: 8, bottom: 0 }}>
                      <CartesianGrid stroke="#e2e8f0" strokeDasharray="3 4" horizontal={false} />
                      <XAxis type="number" tickFormatter={(v) => (v >= 1000 ? `${Math.round(v / 1000)}k` : v)} />
                      <YAxis type="category" dataKey="name" width={100} tick={{ fontSize: 11 }} />
                      <Tooltip formatter={(v) => money(v)} />
                      <Bar dataKey="value" fill="#2563eb" name="Ingresos" radius={[0, 4, 4, 0]} />
                    </BarChart>
                  </ResponsiveContainer>
                </ChartCard>

                <ChartCard title="Nuevos vs recurrentes">
                  <ResponsiveContainer width="100%" height="100%">
                    <PieChart>
                      <Pie data={nuevosRec} dataKey="value" nameKey="name" innerRadius={50} outerRadius={80} paddingAngle={3}>
                        {nuevosRec.map((_, i) => <Cell key={i} fill={COLORS[i % COLORS.length]} />)}
                      </Pie>
                      <Tooltip />
                      <Legend />
                    </PieChart>
                  </ResponsiveContainer>
                </ChartCard>

                <ChartCard title="Estado de pagos">
                  <ResponsiveContainer width="100%" height="100%">
                    <PieChart>
                      <Pie data={estadoPagos} dataKey="value" nameKey="name" innerRadius={45} outerRadius={80}>
                        {estadoPagos.map((_, i) => <Cell key={i} fill={COLORS[i % COLORS.length]} />)}
                      </Pie>
                      <Tooltip />
                      <Legend />
                    </PieChart>
                  </ResponsiveContainer>
                </ChartCard>

                <ChartCard title="Crecimiento % mensual">
                  <ResponsiveContainer width="100%" height="100%">
                    <LineChart data={mensual} margin={{ top: 8, right: 12, left: 0, bottom: 0 }}>
                      <CartesianGrid stroke="#e2e8f0" strokeDasharray="3 4" vertical={false} />
                      <XAxis dataKey="name" tick={{ fontSize: 11 }} />
                      <YAxis tick={{ fontSize: 10 }} unit="%" />
                      <Tooltip formatter={(v) => (v == null ? 'N/D' : `${v}%`)} />
                      <Line type="monotone" dataKey="crecimiento_pct" stroke="#D6A21E" strokeWidth={2.5} connectNulls />
                    </LineChart>
                  </ResponsiveContainer>
                </ChartCard>
              </section>
            </>
          )}
        </div>
      </main>
    </div>
  );
}
