import 'package:flutter/material.dart';

class TDSTurbidityPage extends StatelessWidget {
  const TDSTurbidityPage({super.key});

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text("TDS / Turbidity"),
        backgroundColor: const Color(0xFF64B5F6),
      ),
      body: const Center(
        child: Text(
          "TDS / Turbidity Monitoring Page",
          style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
        ),
      ),
    );
  }
}
