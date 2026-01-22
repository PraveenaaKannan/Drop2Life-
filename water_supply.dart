import 'dart:convert';
import 'package:flutter/material.dart';
import 'package:http/http.dart' as http;

class UserWaterSchedulePage extends StatefulWidget {
  final String userEmail;

  const UserWaterSchedulePage({super.key, required this.userEmail});

  @override
  State<UserWaterSchedulePage> createState() => _UserWaterSchedulePageState();
}

class _UserWaterSchedulePageState extends State<UserWaterSchedulePage> {
  bool isLoading = true;
  bool isScheduleValidToday = false;

  String? startTime;
  String? endTime;
  String? streetName;
  String? subLocalityName;

  @override
  void initState() {
    super.initState();
    fetchUserSchedule();
  }

  Future<void> fetchUserSchedule() async {
    setState(() => isLoading = true);

    try {
      final response = await http.post(
        Uri.parse('http://10.144.16.64/drop2life/get_user_schedule.php'),
        body: {'email': widget.userEmail},
      );

      final jsonResp = json.decode(response.body);

      if (jsonResp['status'] == 'success') {
        streetName = jsonResp['street'];
        subLocalityName = jsonResp['sub_locality'];
        startTime = jsonResp['start_time'];
        endTime = jsonResp['end_time'];
        String? lastUpdated = jsonResp['last_updated'];

        // Check if schedule is valid today
        if (lastUpdated != null) {
          DateTime today = DateTime.now();
          DateTime last = DateTime.parse(lastUpdated);
          if (today.year == last.year &&
              today.month == last.month &&
              today.day == last.day) {
            isScheduleValidToday = true;
          } else {
            isScheduleValidToday = false;
          }
        }
      } else {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(jsonResp['message'] ?? 'No schedule found')),
        );
      }
    } catch (e) {
      ScaffoldMessenger.of(context)
          .showSnackBar(const SnackBar(content: Text('Server error')));
    }

    setState(() => isLoading = false);
  }

  @override
  Widget build(BuildContext context) {
    final themeColor = Colors.blue[700];

    return Scaffold(
      appBar: AppBar(
        title: const Text('My Water Schedule'),
        backgroundColor: themeColor,
      ),
      body: Center(
        child: isLoading
            ? const CircularProgressIndicator()
            : isScheduleValidToday && startTime != null && endTime != null
            ? Card(
          margin: const EdgeInsets.all(16),
          elevation: 8,
          shape: RoundedRectangleBorder(
              borderRadius: BorderRadius.circular(16)),
          child: Padding(
            padding: const EdgeInsets.all(24.0),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                Text(
                  'Water Supply Timing',
                  style: TextStyle(
                      fontSize: 20,
                      fontWeight: FontWeight.bold,
                      color: themeColor),
                ),
                const SizedBox(height: 10),
                if (streetName != null && subLocalityName != null)
                  Text(
                    '$streetName, $subLocalityName',
                    style: const TextStyle(fontSize: 16),
                  ),
                const SizedBox(height: 20),
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    const Text('Start Time:',
                        style: TextStyle(fontWeight: FontWeight.bold)),
                    Text(startTime!),
                  ],
                ),
                const SizedBox(height: 10),
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    const Text('End Time:',
                        style: TextStyle(fontWeight: FontWeight.bold)),
                    Text(endTime!),
                  ],
                ),
              ],
            ),
          ),
        )
            : const Text(
          'No schedule found for today for your street/sub-locality.',
          style: TextStyle(fontSize: 16),
          textAlign: TextAlign.center,
        ),
      ),
    );
  }
}
