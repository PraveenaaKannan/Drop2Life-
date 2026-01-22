import 'package:flutter/material.dart';

class TechnicianDashboard extends StatelessWidget {
  final Map<String, dynamic>? technicianData; // Accept logged-in data

  const TechnicianDashboard({super.key, this.technicianData});

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text("Technician Dashboard"),
        backgroundColor: Colors.blue[800],
      ),
      body: Center(
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Text(
              "Welcome, ${technicianData?['name'] ?? 'Technician'}",
              style: const TextStyle(fontSize: 22),
            ),
            const SizedBox(height: 10),
            Text(
              "Email: ${technicianData?['email'] ?? ''}",
              style: const TextStyle(fontSize: 18),
            ),
            const SizedBox(height: 10),
            Text(
              "Phone: ${technicianData?['phone'] ?? ''}",
              style: const TextStyle(fontSize: 18),
            ),
          ],
        ),
      ),
    );
  }
}
