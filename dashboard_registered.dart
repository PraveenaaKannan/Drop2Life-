import 'package:flutter/material.dart';
import 'my_reports_page.dart';
import 'package:drop2life/my_rewards.dart';
import 'my_complaints.dart'; // Make sure you have this page for displaying complaints
import 'water_supply.dart';
import 'turbitity_page.dart';
class DashboardScreen extends StatelessWidget {
  final String userName;
  final String userEmail;

  const DashboardScreen({
    Key? key,
    required this.userName,
    required this.userEmail,
  }) : super(key: key);

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: Text("Welcome, $userName"),
        actions: [
          IconButton(
            icon: const Icon(Icons.logout),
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
              icon: Icons.report_problem,
              title: "Report Complaint",
              onTap: () {
                Navigator.push(
                  context,
                  MaterialPageRoute(
                    builder: (context) =>
                        ReportComplaintPage(userEmail: userEmail),
                  ),
                );
              },
            ),
            _dashboardTile(
              icon: Icons.water_drop,
              title: "Today’s Water Supply",
              onTap: () {
                Navigator.push(
                  context,
                  MaterialPageRoute(
                    builder: (context) => UserWaterSchedulePage(userEmail: userEmail),
                  ),
                );// Navigate to water timings page
              },
            ),
            _dashboardTile(
              icon: Icons.opacity,
              title: "TDS / Turbidity",
              onTap: () {
                Navigator.push(
                  context,
                  MaterialPageRoute(
                    builder: (context) => UserTDSTurbidityPage(userEmail: userEmail),
                  ),
                );// Navigate to water quality page
              },
            ),
            _dashboardTile(
              icon: Icons.list_alt,
              title: "My Complaints",
              onTap: () {
                Navigator.push(
                  context,
                  MaterialPageRoute(
                    builder: (context) => MyComplaintsPage(userEmail: userEmail),
                  ),
                );
              },
            ),
            _dashboardTile(
              icon: Icons.eco,
              title: "Eco-Points",
              onTap: () {
                Navigator.push(
                  context,
                  MaterialPageRoute(
                    builder: (context) => MyRewardsPage(userEmail: userEmail),
                  ),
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
    required VoidCallback onTap,
  }) {
    return GestureDetector(
      onTap: onTap,
      child: Card(
        elevation: 4,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Icon(icon, size: 50, color: Colors.blueAccent),
            const SizedBox(height: 10),
            Text(
              title,
              textAlign: TextAlign.center,
              style: const TextStyle(
                fontSize: 16,
                fontWeight: FontWeight.bold,
              ),
            ),
          ],
        ),
      ),
    );
  }
}
