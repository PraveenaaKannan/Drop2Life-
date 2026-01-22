import 'dart:convert';
import 'package:flutter/material.dart';
import 'package:http/http.dart' as http;

class MyComplaintsPage extends StatefulWidget {
  final String userEmail;
  const MyComplaintsPage({super.key, required this.userEmail});

  @override
  State<MyComplaintsPage> createState() => _MyComplaintsPageState();
}

class _MyComplaintsPageState extends State<MyComplaintsPage> {
  bool loading = true;
  List complaints = [];
  final String baseUrl = "http://10.144.16.64/drop2life";

  // Each complaint's local rating and feedback stored separately
  final Map<String, int> ratingMap = {};
  final Map<String, TextEditingController> feedbackControllers = {};

  @override
  void initState() {
    super.initState();
    fetchComplaints();
  }

  Future<void> fetchComplaints() async {
    try {
      final uri = Uri.parse("$baseUrl/get_user_complaints.php");
      final response = await http.post(uri, body: {'email': widget.userEmail});

      if (response.statusCode == 200) {
        final data = json.decode(response.body);
        setState(() {
          complaints = data['complaints'] ?? [];
          loading = false;
        });
      } else {
        setState(() => loading = false);
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text('Server error: ${response.statusCode}')),
        );
      }
    } catch (e) {
      setState(() => loading = false);
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('Error fetching complaints: $e')),
      );
    }
  }

  Future<void> _submitFeedback(String ticketId, int rating, String feedback) async {
    try {
      final response = await http.post(
        Uri.parse("$baseUrl/submit_feedback.php"),
        body: {
          'ticket_id': ticketId,
          'rating': rating.toString(),
          'feedback': feedback,
        },
      );

      final data = json.decode(response.body);

      if (data['status'] == 'success') {
        showDialog(
          context: context,
          builder: (_) => AlertDialog(
            title: const Text("✅ Feedback Submitted"),
            content: const Text("Thank you for your valuable feedback!"),
            actions: [
              TextButton(
                onPressed: () {
                  Navigator.pop(context);
                  fetchComplaints();
                },
                child: const Text("OK"),
              ),
            ],
          ),
        );
      } else {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(data['message'] ?? 'Error submitting feedback')),
        );
      }
    } catch (e) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text("Error: $e")),
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text("My Complaints"),
        backgroundColor: Colors.blue[800],
      ),
      body: loading
          ? const Center(child: CircularProgressIndicator())
          : complaints.isEmpty
          ? Center(
        child: Text(
          "No complaints found",
          style: TextStyle(fontSize: 18, color: Colors.blue[700]),
        ),
      )
          : ListView.builder(
        padding: const EdgeInsets.all(16),
        itemCount: complaints.length,
        itemBuilder: (context, index) {
          final complaint = complaints[index];
          final status = complaint['status'] ?? 'Pending';
          final isResolved = status == 'Resolved';
          final ticketId = complaint['ticket_id'] ?? '';
          final afterPhoto = complaint['after_photo'] ?? '';

          ratingMap.putIfAbsent(ticketId, () => 0);
          feedbackControllers.putIfAbsent(ticketId, () => TextEditingController());

          return Card(
            elevation: 3,
            shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(12)),
            margin: const EdgeInsets.only(bottom: 12),
            child: Padding(
              padding: const EdgeInsets.all(12),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    "Ticket ID: $ticketId",
                    style: TextStyle(
                        fontWeight: FontWeight.bold,
                        fontSize: 16,
                        color: Colors.blue[900]),
                  ),
                  const SizedBox(height: 6),
                  Text(
                    "Type: ${complaint['complaint_type'] ?? 'N/A'}",
                    style: TextStyle(
                        fontWeight: FontWeight.bold,
                        color: Colors.blue[800]),
                  ),
                  const SizedBox(height: 4),
                  Text("Description: ${complaint['description'] ?? ''}"),
                  const SizedBox(height: 6),
                  Text("Street: ${complaint['throughfare'] ?? ''}",
                      style: TextStyle(color: Colors.blue[700])),
                  Text("Sub-locality: ${complaint['sub_locality'] ?? ''}",
                      style: TextStyle(color: Colors.blue[700])),
                  Text("District/Ward: ${complaint['district'] ?? ''}",
                      style: TextStyle(color: Colors.blue[700])),
                  const SizedBox(height: 6),


                  if (isResolved && afterPhoto.toString().isNotEmpty)
                    Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        const SizedBox(height: 10),
                        const Text("After Photo:",
                            style: TextStyle(
                                fontWeight: FontWeight.bold)),
                        const SizedBox(height: 6),
                        Image.network(
                          afterPhoto.startsWith("http")
                              ? afterPhoto
                              : "$baseUrl/$afterPhoto",
                          height: 180,
                          width: double.infinity,
                          fit: BoxFit.cover,
                        ),
                      ],
                    ),

                  const SizedBox(height: 10),
                  Text(
                    "Status: $status",
                    style: TextStyle(
                      fontWeight: FontWeight.bold,
                      color:
                      isResolved ? Colors.green : Colors.orange,
                    ),
                  ),

                  if (isResolved)
                    Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        const Divider(),
                        const Text(
                          "Give Feedback:",
                          style: TextStyle(
                              fontSize: 16,
                              fontWeight: FontWeight.bold),
                        ),
                        Row(
                          children: List.generate(5, (i) {
                            final starIndex = i + 1;
                            return IconButton(
                              icon: Icon(
                                Icons.star,
                                color: starIndex <=
                                    ratingMap[ticketId]!
                                    ? Colors.amber
                                    : Colors.grey,
                              ),
                              onPressed: () {
                                setState(() {
                                  ratingMap[ticketId] = starIndex;
                                });
                              },
                            );
                          }),
                        ),
                        TextField(
                          controller:
                          feedbackControllers[ticketId],
                          decoration: const InputDecoration(
                            hintText: "Write your feedback...",
                            border: OutlineInputBorder(),
                          ),
                          maxLines: 3,
                        ),
                        const SizedBox(height: 8),
                        ElevatedButton(
                          style: ElevatedButton.styleFrom(
                              backgroundColor: Colors.blue[700]),
                          onPressed: () {
                            final rating = ratingMap[ticketId] ?? 0;
                            final feedback =
                            feedbackControllers[ticketId]!
                                .text
                                .trim();
                            if (rating == 0 || feedback.isEmpty) {
                              ScaffoldMessenger.of(context)
                                  .showSnackBar(const SnackBar(
                                  content: Text(
                                      "Please rate and write feedback.")));
                            } else {
                              _submitFeedback(
                                  ticketId, rating, feedback);
                            }
                          },
                          child: const Text("Submit Feedback"),
                        ),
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
