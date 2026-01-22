import 'dart:convert';
import 'package:flutter/material.dart';
import 'package:http/http.dart' as http;

class UserTDSTurbidityPage extends StatefulWidget {
  final String userEmail;
  const UserTDSTurbidityPage({super.key, required this.userEmail});

  @override
  State<UserTDSTurbidityPage> createState() => _UserTDSTurbidityPageState();
}

class _UserTDSTurbidityPageState extends State<UserTDSTurbidityPage> {
  bool isLoading = true;
  double? tds;
  double? turbidity;
  String? date;
  String message = "Loading...";

  @override
  void initState() {
    super.initState();
    fetchTDSData();
  }

  Future<void> fetchTDSData() async {
    try {
      final response = await http.post(
        Uri.parse("http://10.144.16.64/drop2life/get_tds_turbidity.php"),
        body: {'email': widget.userEmail},
      );

      // Print full response for debugging
      print("Response: ${response.body}");

      final jsonResp = json.decode(response.body);

      if (jsonResp['status'] == 'success' && jsonResp['data'] != null) {
        setState(() {
          tds = double.tryParse(jsonResp['data']['tds'].toString());
          turbidity = double.tryParse(jsonResp['data']['turbidity'].toString());
          date = jsonResp['data']['date'] ?? 'Unknown';
          isLoading = false;
        });
      } else {
        setState(() {
          message = jsonResp['message'] ?? "No data available";
          isLoading = false;
        });
      }
    } catch (e) {
      setState(() {
        message = "Error fetching data: $e";
        isLoading = false;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    final themeColor = Colors.blue[800];

    return Scaffold(
      appBar: AppBar(
        title: const Text("TDS & Turbidity"),
        backgroundColor: themeColor,
      ),
      body: Center(
        child: isLoading
            ? const CircularProgressIndicator()
            : (tds == null || turbidity == null)
            ? Text(message, style: const TextStyle(color: Colors.red))
            : Card(
          elevation: 8,
          margin: const EdgeInsets.all(16),
          shape: RoundedRectangleBorder(
              borderRadius: BorderRadius.circular(16)),
          child: Padding(
            padding: const EdgeInsets.all(24),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                Text("Water Quality Report ($date)",
                    style: const TextStyle(
                        fontSize: 20,
                        fontWeight: FontWeight.bold)),
                const SizedBox(height: 20),
                Row(
                  mainAxisAlignment:
                  MainAxisAlignment.spaceBetween,
                  children: [
                    const Text("TDS:", style: TextStyle(fontSize: 18)),
                    Text(
                      "$tds ppm",
                      style: TextStyle(
                          fontSize: 18,
                          color: (tds ?? 0) > 150
                              ? Colors.red
                              : Colors.green),
                    ),
                  ],
                ),
                Text(
                  (tds ?? 0) > 150
                      ? "⚠️ Not Safe for Drinking"
                      : "✅ Safe for Drinking",
                  style: TextStyle(
                      color: (tds ?? 0) > 150
                          ? Colors.red
                          : Colors.green,
                      fontWeight: FontWeight.bold),
                ),
                const SizedBox(height: 20),
                Row(
                  mainAxisAlignment:
                  MainAxisAlignment.spaceBetween,
                  children: [
                    const Text("Turbidity:",
                        style: TextStyle(fontSize: 18)),
                    Text(
                      "$turbidity NTU",
                      style: TextStyle(
                          fontSize: 18,
                          color: (turbidity ?? 0) < 1
                              ? Colors.green
                              : Colors.red),
                    ),
                  ],
                ),
                Text(
                  (turbidity ?? 0) < 1
                      ? "💧 Suitable for Drinking"
                      : "🚫 Not Suitable for Drinking",
                  style: TextStyle(
                      color: (turbidity ?? 0) < 1
                          ? Colors.green
                          : Colors.red,
                      fontWeight: FontWeight.bold),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}
