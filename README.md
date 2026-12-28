# Rastreador de Tiempos de Ciclo y Cuellos de Botella (SLA Tracker)

Aplicación web analítica diseñada para el **control de tiempos operativos, medición de Acuerdos de Nivel de Servicio (SLA) y detección automática de cuellos de botella** en flujos de trabajo de logística, compras y operaciones.

---

## 🎯 Propósito del Proyecto (Caso de Uso)

En cadenas de suministro y procesos administrativos multi-etapa, los retrasos suelen ocultarse detrás de promedios generales. Esta herramienta descompone cada proceso por fase y responsable para:

* **Identificar cuellos de botella en tiempo real:** Detecta automáticamente qué etapa del flujo acumula mayor desviación respecto al tiempo objetivo establecido.
* **Medir el nivel de servicio (SLA %):** Calcula el porcentaje exacto de operaciones entregadas dentro del plazo acordado.
* **Auditar carga y desempeño:** Permite filtrar por etapa operativa e importar bitácoras históricas desde archivos `.csv` para análisis retrospectivo.

---

## 🛠️ Stack Tecnológico y Arquitectura

* **Backend:** PHP 8.2 con PDO y consultas preparadas (prevención de inyección SQL).
* **Base de Datos:** SQLite embebido con inicialización automática y datos operativos de ejemplo precargados.
* **Frontend:** HTML5 y CSS3 responsivo con barras comparativas dinámicas que cambian de color automáticamente cuando una etapa supera su SLA objetivo.
* **Despliegue:** Contenedor Docker (`php:8.2-apache`) listo para despliegue continuo en plataformas PaaS como **Render**.

---

## 📊 Funcionalidades Principales

1. **Indicadores Clave de Rendimiento (KPIs):** Tasa global de cumplimiento SLA (`%`), tiempo de ciclo promedio por etapa (`hrs`), identificación automática del cuello de botella principal y conteo de etapas evaluadas.
2. **Visualización de Cuellos de Botella:** Gráfico comparativo entre el tiempo objetivo y el tiempo real promedio por cada fase del proceso (Recepción, Revisión Aduanal, Aprobación Financiera, Despacho).
3. **Ingesta de Datos Flexible:** Carga masiva por archivos `.csv` (soporte automático para delimitadores `,` y `;`) y registro manual de tickets individuales.
4. **Auditoría Detallada:** Tabla filtrable por etapa con cálculo de desviación en horas y etiquetas de estado (*En Tiempo* vs. *Fuera de SLA*).

---

## 📂 Estructura del Repositorio

```text
├── Dockerfile       # Configuración Apache + PHP 8.2 + extensión SQLite
├── index.php        # Dashboard principal, cálculo de KPIs y detección de cuellos de botella
├── acciones.php     # Controlador POST para carga CSV, altas manuales y reinicio de datos
├── db.php           # Conexión PDO SQLite y precarga de escenarios operativos
├── ejemplo_sla.csv  # Archivo CSV de muestra listo para importar
└── README.md        # Documentación técnica y funcional del proyecto
```

---

## 🚀 Ejecución Local

### Con Docker
```bash
docker build -t sla-tracker .
docker run -p 8080:80 sla-tracker
```
Abrir en el navegador: `http://localhost:8080`

### Con PHP local
```bash
php -S localhost:8000
```
