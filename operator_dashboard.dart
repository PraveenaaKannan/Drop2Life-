import 'package:flutter/material.dart';
import 'operator_daily_checklist.dart';
import 'start_supply.dart';
import 'tds_turbidity_page.dart';
import 'operator_complaint.dart';

class OperatorDashboard extends StatelessWidget {
  final String operatorName;
  final String operatorEmail;

  const OperatorDashboard({
    super.key,
    required this.operatorName,
    required this.operatorEmail,
  });

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: const Color(0xFFE6F3FF), // light blue background
      appBar: AppBar(
        backgroundColor: const Color(0xFF64B5F6),
        title: Text(
          'Welcome, $operatorName',
          style: const TextStyle(
            color: Colors.white,
            fontWeight: FontWeight.bold,
          ),
        ),
        actions: [
          IconButton(
            icon: const Icon(Icons.logout, color: Colors.white),
            onPressed: () {
              Navigator.pop(context);
            },
          ),
        ],
      ),
      body: Padding(
        padding: const EdgeInsets.all(16),
        child: GridView.count(
          crossAxisCount: 2,
          crossAxisSpacing: 16,
          mainAxisSpacing: 16,
          children: [
            _dashboardTile(
              icon: Icons.check_circle_outline,
              title: "Daily Checklist",
              color: Colors.lightBlueAccent,
              onTap: () {
                Navigator.push(
                  context,
                  MaterialPageRoute(
                      builder: (context) =>  DailyChecklistScreen(operatorName: operatorName, operatorEmail: operatorEmail,)),
                );
              },
            ),
            _dashboardTile(
              icon: Icons.water_drop,
              title: "Start Supply",
              color: Colors.blueAccent,
              onTap: () {
                Navigator.push(
                  context,
                  MaterialPageRoute(
                      builder: (context) => const StartSupplyPage()),
                );
              },
            ),
            _dashboardTile(
              icon: Icons.science_outlined,
              title: "Complaint page",
              color: Colors.tealAccent,
              onTap: () {
                Navigator.push(
                  context,
                  MaterialPageRoute(
                      builder: (context) => RaiseComplaintScreen(operatorName: operatorName, operatorEmail: operatorEmail,)),
                );
              },
            ),
          ],
        ),
      ),
    );
  }

  Widget _dashboardTile({
    required IconData icon,
    required String title,
    required Color color,
    required VoidCallback onTap,
  }) {
    return GestureDetector(
      onTap: onTap,
      child: Card(
        color: Colors.white,
        elevation: 6,
        shadowColor: Colors.blueAccent.withOpacity(0.4),
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(15)),
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            CircleAvatar(
              backgroundColor: color.withOpacity(0.2),
              radius: 35,
              child: Icon(icon, size: 40, color: color),
            ),
            const SizedBox(height: 10),
            Text(
              title,
              textAlign: TextAlign.center,
              style: const TextStyle(
                fontSize: 16,
                fontWeight: FontWeight.bold,
                color: Colors.black87,
              ),
            ),
          ],
        ),
      ),
    );
  }
}
