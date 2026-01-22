import 'package:flutter/material.dart';

class OperatorReportsPage extends StatefulWidget {
  @override
  _OperatorReportsPageState createState() => _OperatorReportsPageState();
}

class _OperatorReportsPageState extends State<OperatorReportsPage> {
  // Dummy data — replace this with data fetched from your database/API
  List<Map<String, dynamic>> reports = [
    {
      'id': 'CMP001',
      'type': 'Leakage',
      'desc': 'Pipe leakage near main street tap.',
      'location': '10.9563, 78.0804 - Main Street',
      'photo': 'assets/images/leakage.jpg',
      'status': 'Pending',
    },
    {
      'id': 'CMP002',
      'type': 'Poor Water Quality',
      'desc': 'Water appears muddy and has bad odor.',
      'location': '10.9601, 78.0752 - Gandhi Nagar',
      'photo': 'assets/images/water_quality.jpg',
      'status': 'In Progress',
    },
  ];

  void _updateStatus(int index, String newStatus) {
    setState(() {
      reports[index]['status'] = newStatus;
    });
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(content: Text('Status updated to $newStatus')),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: Text('Reports'),
        backgroundColor: Colors.blue.shade700,
      ),
      body: ListView.builder(
        itemCount: reports.length,
        itemBuilder: (context, index) {
          var report = reports[index];
          return Card(
            elevation: 5,
            margin: EdgeInsets.all(10),
            shape: RoundedRectangleBorder(
              borderRadius: BorderRadius.circular(12),
            ),
            child: Padding(
              padding: const EdgeInsets.all(12.0),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text('Complaint ID: ${report['id']}',
                      style: TextStyle(fontWeight: FontWeight.bold)),
                  SizedBox(height: 5),
                  Text('Type: ${report['type']}'),
                  SizedBox(height: 5),
                  Text('Description: ${report['desc']}'),
                  SizedBox(height: 5),
                  Text('Location: ${report['location']}'),
                  SizedBox(height: 10),
                  Image.asset(report['photo'], height: 150, fit: BoxFit.cover),
                  SizedBox(height: 10),
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      Text('Status: ${report['status']}',
                          style: TextStyle(
                            color: report['status'] == 'Pending'
                                ? Colors.red
                                : Colors.green,
                            fontWeight: FontWeight.bold,
                          )),
                      PopupMenuButton<String>(
                        onSelected: (value) => _updateStatus(index, value),
                        itemBuilder: (context) => [
                          PopupMenuItem(value: 'Pending', child: Text('Pending')),
                          PopupMenuItem(value: 'In Progress', child: Text('In Progress')),
                          PopupMenuItem(value: 'Resolved', child: Text('Resolved')),
                        ],
                        child: Icon(Icons.more_vert, color: Colors.grey.shade700),
                      )
                    ],
                  ),
                ],
              ),
            ),
          );
        },
      ),
    );
  }
}
