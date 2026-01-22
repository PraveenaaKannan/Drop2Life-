import 'package:flutter/material.dart';

class OperatorNotifications extends StatelessWidget {
  const OperatorNotifications({super.key});

  @override
  Widget build(BuildContext context) {
    // Sample notifications (you can later fetch from backend)
    final List<Map<String, String>> notifications = [
      {
        'title': '⚠️ Incorrect TDS Reading',
        'message': 'The TDS value entered yesterday was unusually high. Please recheck your measurement.',
        'time': '2 hours ago',
      },
      {
        'title': '🔧 Maintenance Reminder',
        'message': 'The motor at Ward 5 requires maintenance check this week.',
        'time': 'Yesterday, 5:00 PM',
      },
      {
        'title': '⏰ Delay Alert',
        'message': 'Supply start was delayed by 15 minutes at Ward 2 today. Ensure on-time operation tomorrow.',
        'time': 'Today, 9:45 AM',
      },
    ];

    return Scaffold(
      appBar: AppBar(
        backgroundColor: Colors.lightBlueAccent,
        title: const Text("Notifications"),
      ),
      backgroundColor: Colors.blueGrey[50],
      body: ListView.builder(
        padding: const EdgeInsets.all(16),
        itemCount: notifications.length,
        itemBuilder: (context, index) {
          final notification = notifications[index];
          return Card(
            elevation: 5,
            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(15)),
            margin: const EdgeInsets.only(bottom: 16),
            child: ListTile(
              contentPadding: const EdgeInsets.all(16),
              leading: const Icon(Icons.notifications_active, color: Colors.blueAccent, size: 30),
              title: Text(
                notification['title']!,
                style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 16),
              ),
              subtitle: Padding(
                padding: const EdgeInsets.only(top: 8),
                child: Text(
                  notification['message']!,
                  style: const TextStyle(fontSize: 14, color: Colors.black87),
                ),
              ),
              trailing: Text(
                notification['time']!,
                style: const TextStyle(color: Colors.grey, fontSize: 12),
              ),
            ),
          );
        },
      ),
    );
  }
}
