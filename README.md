<div align="center">

# AWS Three-Tier High Availability Web Architecture  
### Arquitectura Web de Tres Capas de Alta Disponibilidad en AWS

**[🇺🇸 English Version](#-english-version) | [🇪🇸 Versión en Español](#-versión-en-español)**

</div>

---

## 🇺🇸 English Version

Production-grade **3-Tier Web Architecture** deployed on Amazon Web Services (AWS) designed for **High Availability (Multi-AZ)**, **Horizontal Auto-Scaling**, and **Defense-in-Depth Network Security**.

### Architecture Overview

The infrastructure isolates the presentation, application, and data layers across two Availability Zones (`us-east-1a` and `us-east-1b`) inside a custom Virtual Private Cloud (`VPC-PL`), ensuring fault tolerance and zero single points of failure.

#### Traffic & Data Flow
1. **Static Assets Delivery:** End-users retrieve static media assets directly from an **Amazon S3** bucket (`s3-estaticos-pl-2026`) via HTTPS.
2. **Load Balancing:** Incoming HTTP traffic (port `80`) enters through an Internet Gateway (`IGW-PL`) and hits an internet-facing **Application Load Balancer** (`ALB-WEB-PL`).
3. **Compute & Auto Scaling:** The ALB distributes requests across healthy **Amazon EC2** instances (`EC2-WEB-PL`) running Amazon Linux 2023 (Apache + PHP), managed by an **Auto Scaling Group** (`ASG-WEB-PL`) across public subnets.
4. **Data Persistence:** Web servers read and write relational data to an **Amazon RDS MySQL Multi-AZ** database (`rds-db-pl`) isolated inside private subnets with no direct internet exposure.
5. **Private S3 Access:** A **VPC Gateway Endpoint** (`VPCE-S3-PL`) routes internal S3 traffic through the AWS private backbone.

### Infrastructure Components

| Layer | AWS Service | Resource Name | Configuration & Purpose |
| :--- | :--- | :--- | :--- |
| **Networking** | Amazon VPC | `VPC-PL` | Custom CIDR `10.0.0.0/16` spanning `us-east-1a` & `us-east-1b` |
| **Networking** | Subnets (4) | `Subnet-Public-1A/1B-PL`<br>`Subnet-Private-1A/1B-PL` | 2 Public subnets for ALB/EC2; 2 Private subnets for RDS |
| **Networking** | Gateway & Endpoint | `IGW-PL`, `VPCE-S3-PL` | Internet access for public tier & private backbone route to S3 |
| **Security** | Security Groups | `SG-ALB-PL`<br>`SG-WEB-PL`<br>`SG-DB-PL` | Chained least-privilege firewall rules (`Internet -> ALB -> EC2 -> RDS`) |
| **Load Balancing** | Application Load Balancer | `ALB-WEB-PL` / `TG-WEB-PL` | Layer 7 HTTP routing with automated health checks on port `80` |
| **Compute** | Auto Scaling & EC2 | `ASG-WEB-PL` / `LT-WEB-PL` | Amazon Linux 2023 (`Min: 2`, `Desired: 2`, `Max: 4`) bootstrapped via User Data |
| **Database** | Amazon RDS (MySQL) | `rds-db-pl` | Multi-AZ deployment (`db.t3.micro`) in isolated private subnet group |
| **Storage** | Amazon S3 | `s3-estaticos-pl-2026` | Static object hosting with read-only public bucket policy |

### Security Design (Least Privilege)

Network access is strictly enforced through **Security Group Chaining** rather than broad CIDR blocks:

* **`SG-ALB-PL` (Edge):** Allows inbound HTTP (`80`) from `0.0.0.0/0`.
* **`SG-WEB-PL` (Compute):** Allows inbound HTTP (`80`) **exclusively** from `SG-ALB-PL` (blocks direct public access to EC2 instances).
* **`SG-DB-PL` (Data):** Allows inbound MySQL (`3306`) **exclusively** from `SG-WEB-PL` and resides in private route tables with zero routes to `IGW-PL`.
* **IMDSv2 Enforcement:** EC2 instance metadata queries require session-oriented tokens (`X-aws-ec2-metadata-token`) to prevent SSRF vulnerabilities.

### Repository Structure

```text
aws-three-tier-ha-architecture/
├── scripts/
│   └── user-data.sh        # Automated EC2 bootstrapping script (Apache, PHP, MySQL client)
├── src/
│   └── index.php           # Web application querying RDS Multi-AZ and EC2 IMDSv2 metadata
└── README.md               # Bilingual architectural documentation and deployment guide


## 🇪🇸 Versión en Español

**Arquitectura Web de 3 Capas** de nivel productivo desplegada en Amazon Web Services (AWS), diseñada bajo principios de **Alta Disponibilidad (Multi-AZ)**, **Escalabilidad Horizontal Automática** y **Seguridad en Profundidad**.

### Descripción General de la Arquitectura

La infraestructura aísla las capas de presentación, aplicación y datos a través de dos Zonas de Disponibilidad (`us-east-1a` y `us-east-1b`) dentro de una nube privada virtual personalizada (`VPC-PL`), garantizando tolerancia a fallos y eliminando puntos únicos de falla.

#### Flujo de Tráfico y Datos
1. **Entrega de Contenido Estático:** Los usuarios obtienen los recursos multimedia directamente desde un bucket de **Amazon S3** (`s3-estaticos-pl-2026`) mediante HTTPS.
2. **Balanceo de Carga:** El tráfico HTTP entrante (puerto `80`) ingresa a través de un Internet Gateway (`IGW-PL`) hacia un **Application Load Balancer** orientado a internet (`ALB-WEB-PL`).
3. **Cómputo y Auto Scaling:** El ALB distribuye las solicitudes entre instancias saludables de **Amazon EC2** (`EC2-WEB-PL`) ejecutando Amazon Linux 2023 (Apache + PHP), gestionadas por un **Auto Scaling Group** (`ASG-WEB-PL`) en subredes públicas.
4. **Persistencia de Datos:** Los servidores web leen y escriben datos relacionales en una base de datos **Amazon RDS MySQL Multi-AZ** (`rds-db-pl`) aislada en subredes privadas sin exposición directa a internet.
5. **Acceso Privado a S3:** Un **VPC Gateway Endpoint** (`VPCE-S3-PL`) enruta el tráfico interno hacia S3 mediante la red troncal privada de AWS.

### Componentes de la Infraestructura

| Capa | Servicio AWS | Nombre del Recurso | Configuración y Propósito |
| :--- | :--- | :--- | :--- |
| **Redes** | Amazon VPC | `VPC-PL` | Bloque CIDR `10.0.0.0/16` distribuido en `us-east-1a` y `us-east-1b` |
| **Redes** | Subredes (4) | `Subnet-Public-1A/1B-PL`<br>`Subnet-Private-1A/1B-PL` | 2 subredes públicas para ALB/EC2; 2 subredes privadas para RDS |
| **Redes** | Gateway y Endpoint | `IGW-PL`, `VPCE-S3-PL` | Salida a internet para capa pública y ruta privada hacia S3 |
| **Seguridad** | Security Groups | `SG-ALB-PL`<br>`SG-WEB-PL`<br>`SG-DB-PL` | Reglas de firewall encadenadas de menor privilegio (`Internet -> ALB -> EC2 -> RDS`) |
| **Balanceo** | Application Load Balancer | `ALB-WEB-PL` / `TG-WEB-PL` | Enrutamiento HTTP de capa 7 con chequeos de salud automáticos en puerto `80` |
| **Cómputo** | Auto Scaling y EC2 | `ASG-WEB-PL` / `LT-WEB-PL` | Amazon Linux 2023 (`Mín: 2`, `Deseado: 2`, `Máx: 4`) aprovisionado vía User Data |
| **Base de Datos** | Amazon RDS (MySQL) | `rds-db-pl` | Despliegue Multi-AZ (`db.t3.micro`) en grupo de subredes privadas aisladas |
| **Almacenamiento** | Amazon S3 | `s3-estaticos-pl-2026` | Alojamiento de objetos estáticos con política de solo lectura pública |

### Diseño de Seguridad (Menor Privilegio)

El acceso de red se controla estrictamente mediante **encadenamiento de Security Groups** en lugar de bloques CIDR abiertos:

* **`SG-ALB-PL` (Borde):** Permite tráfico HTTP entrante (`80`) desde `0.0.0.0/0`.
* **`SG-WEB-PL` (Cómputo):** Permite tráfico HTTP entrante (`80`) **exclusivamente** desde `SG-ALB-PL` (bloqueando el acceso público directo a las instancias EC2).
* **`SG-DB-PL` (Datos):** Permite tráfico MySQL entrante (`3306`) **exclusivamente** desde `SG-WEB-PL` y reside en tablas de enrutamiento privadas sin rutas hacia `IGW-PL`.
* **Uso obligatorio de IMDSv2:** Las consultas de metadatos de EC2 requieren tokens de sesión (`X-aws-ec2-metadata-token`) para prevenir vulnerabilidades SSRF.

### Estructura del Repositorio

```text
aws-three-tier-ha-architecture/
├── scripts/
│   └── user-data.sh        # Script de aprovisionamiento automático EC2 (Apache, PHP, cliente MySQL)
├── src/
│   └── index.php           # Aplicación web con conexión a RDS Multi-AZ y consulta de metadatos IMDSv2
└── README.md               # Documentación arquitectónica bilingüe y guía de despliegue


Autor: Contribuidor del repositorio
