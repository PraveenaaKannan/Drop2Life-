🚰 Drop2Life – Smart Water Supply & Complaint Management System

Drop2Life is a full-stack digital water-governance platform designed to modernize how rural and urban local bodies manage water supply, complaints, field operations, technicians, pump operators, panchayat officers, and district-level workflows.

This system ensures transparent service delivery, real-time monitoring, complaint escalation, and automated technician assignment, making water distribution more efficient, accountable, and citizen-friendly.

🌟 Key Features
👤 Multi-Role Login System

Drop2Life supports multiple government and field-level user roles:

District Collector

Block Officer

Panchayat Officer

Pump Operator

Technician

Public Users (Residents)

Each role has its own dashboard, permissions, and responsibilities.

🛠️ Major Functionalities
📌 1. Complaint Management

Residents can raise complaints related to:

Leakage

Damaged pipe/tank

Poor water quality

Irregular supply

Valve issues

Turbidity/TDS concerns

System Features:

Auto-generated Ticket IDs

Image/Video Upload

Status Tracking

Automated notifications

After-resolve photo upload

Eco-points reward system

📌 2. Automated Technician Assignment

A smart technician rotation system assigns complaints based on:

Sublocality

Last assigned technician

Availability

Ensures fair distribution of field tasks.

📌 3. Water Supply Schedule Management

Admin can configure:

Street-wise water timings

Rotation cycles

Supply duration

Last updated timestamps

Helps residents know exact supply schedules.

📌 4. Daily Checklist for Pump Operators

Pump operators update:

Pump running hours

Tank levels

Valve condition

TDS/Turbidity values

Leakage photos

The system helps detect early supply issues.

📌 5. Multi-Level Escalation Workflow

Complaint automatically escalates from:

Pump Operator → Panchayat Officer

Panchayat Officer → Block Officer

Block Officer → District Collector

Ensures accountability at every stage.

🗂️ Database Overview

The system includes 20+ relational tables with foreign-key integrity:

users – Residents

officers, block_officers, panchayat_officers, collectors

technicians, technician_rotation

pump_operators

complaints, op_complaints

water_schedule

daily_checklist

notifications

blocks, panchayats, sublocalities, streets

This structure ensures a scalable, district-wide water management system.

🏗️ Tech Stack

Backend: PHP / Laravel (or Core PHP)

Database: MySQL / MariaDB

Frontend: HTML, CSS, JavaScript

Authentication: Encrypted Passwords (Bcrypt)

Media Storage: Local file uploads (Images/Videos)

🎯 Impact

Drop2Life improves:

Water supply transparency

Faster complaint resolution

Real-time field monitoring

Accountability among officers

Citizen satisfaction

A complete digital governance solution for rural water supply operations.