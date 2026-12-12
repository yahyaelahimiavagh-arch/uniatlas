import 'package:material_ui/material_ui.dart';

int balancedColumns(double viewport,double available,double scale)=>
  scale>1.4||viewport<=310||available<250?1:viewport>=850&&available>=600?4:viewport>=620&&available>=450?3:2;

// Web flex rows expand the final incomplete row. Avoid intrinsic measurement
// of the whole grid; each tile retains its natural height for long labels.
class BalancedGrid extends StatelessWidget{
 const BalancedGrid({super.key,required this.children,this.gap=7});
 final List<Widget> children;
 final double gap;
 @override
 Widget build(BuildContext context)=>LayoutBuilder(builder:(context,box){
   final count=balancedColumns(MediaQuery.sizeOf(context).width,box.maxWidth,MediaQuery.textScalerOf(context).scale(1));
   return Column(children:[
     for(var start=0;start<children.length;start+=count) ...[
       if(start>0) SizedBox(height:gap),
       Row(crossAxisAlignment:CrossAxisAlignment.start,children:[
         for(var i=start;i<children.length&&i<start+count;i++) ...[
           if(i>start) SizedBox(width:gap),
           Expanded(child:children[i]),
         ],
       ]),
     ],
   ]);
 });
}
